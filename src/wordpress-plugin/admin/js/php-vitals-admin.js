(function ($) {
	"use strict";

	let isRunning = false;
	let testCount = 0;
	let totalTime = 0;
	let iterations = 0;
	let testOutput = [];

	const i18n = phpvitals && phpvitals.i18n ? phpvitals.i18n : {};

	function sprintf(format) {
		const args = Array.prototype.slice.call(arguments, 1);
		let sequential = 0;
		return format.replace(/%(\d+)\$s|%s/g, function (match, number) {
			if (number) {
				const index = parseInt(number, 10) - 1;
				return typeof args[index] !== "undefined" ? args[index] : match;
			}
			const value = args[sequential];
			sequential += 1;
			return typeof value !== "undefined" ? value : match;
		});
	}

	function showAdminNotice(message, type) {
		const noticeType = type === "success" ? "notice-success" : "notice-error";
		const $container = $("#phpvitals-notices");
		if (!$container.length) {
			return;
		}

		const $notice = $("<div>", {
			class: "notice " + noticeType + " is-dismissible",
		}).append($("<p>").text(message));
		$notice.append(
			$("<button>", {
				type: "button",
				class: "notice-dismiss",
			}).append($("<span>", { class: "screen-reader-text" }).text(i18n.dismissNotice || "Dismiss this notice.")),
		);
		$container.empty().append($notice);
		$notice.on("click", ".notice-dismiss", function () {
			$notice.remove();
		});

		if (type === "success") {
			setTimeout(function () {
				$container.find(".notice-success").fadeOut(function () {
					$(this).remove();
				});
			}, 4000);
		}
	}

	function getGrade(time) {
		return new Promise((resolve, reject) => {
			if (!phpvitals || !phpvitals.ajaxurl) {
				reject(new Error("phpvitals object or ajaxurl not available"));
				return;
			}

			const formData = new FormData();
			formData.append("action", "phpvitals_get_grades");
			formData.append("nonce", phpvitals.nonce);

			fetch(phpvitals.ajaxurl, {
				method: "POST",
				body: formData,
				credentials: "same-origin",
			})
				.then((response) => response.json())
				.then((data) => {
					if (data.success && data.data) {
						const grades = data.data;
						if (!Array.isArray(grades)) {
							reject(i18n.invalidGradesFormat);
							return;
						}
						for (const grade of grades) {
							if (time <= grade.avg_value) {
								resolve(grade);
								return;
							}
						}
						resolve(grades[grades.length - 1]);
					} else {
						const errMsg = data.data && data.data.message ? data.data.message : data.data;
						reject(errMsg || i18n.gradesError);
					}
				})
				.catch((error) => reject(error));
		});
	}

	function createTest(data) {
		if (!data || typeof data.test_name === "undefined") {
			return;
		}

		testCount++;
		$("#results").removeClass("is-collapsed");

		const tbody = document.querySelector("#testResultsTable tbody");
		if (!tbody) {
			return;
		}

		let row = null;
		if (typeof data.test_index === "number") {
			row = tbody.querySelector('tr[data-test-index="' + data.test_index + '"]');
		}
		if (!row) {
			row = tbody.insertRow();
			row.setAttribute("data-test-index", String(data.test_index || testCount - 1));
			row.insertCell(0).textContent = data.test_name;
			row.insertCell(1).className = "test-time";
			row.insertCell(2).className = "test-ops";
		}

		const timeCell = row.querySelector(".test-time") || row.cells[1];
		const opsCell = row.querySelector(".test-ops") || row.cells[2];

		if (data.skipped) {
			timeCell.textContent = data.skip_reason || i18n.skipped;
			timeCell.colSpan = 2;
			timeCell.style.color = "#646970";
			timeCell.style.fontStyle = "italic";
			if (opsCell) {
				opsCell.remove();
			}
		} else if (typeof data.time === "number" && typeof data.ops_per_ms === "number") {
			timeCell.colSpan = 1;
			timeCell.style.color = "";
			timeCell.style.fontStyle = "";
			timeCell.textContent = data.time.toFixed(5) + "s";
			if (!opsCell) {
				row.insertCell(2).className = "test-ops";
			}
			row.querySelector(".test-ops").textContent = Math.round(data.ops_per_ms) + " op/ms";
			totalTime += data.time;
			iterations += data.iterations;
			testOutput.push(data);
		}
	}

	function resetTestResultCells() {
		$("#testResultsTable tbody tr").each(function () {
			const $row = $(this);
			if ($row.find("td").length < 3) {
				$row.find("td").slice(1).remove();
				$row.append($("<td>", { class: "test-time" }).html("&mdash;"));
				$row.append($("<td>", { class: "test-ops" }).html("&mdash;"));
			} else {
				$row.find(".test-time").css({ color: "", fontStyle: "" }).attr("colspan", 1).html("&mdash;");
				$row.find(".test-ops").html("&mdash;");
			}
		});
	}

	function addTotalsRow() {
		const tfoot = $("#testResultsTable tfoot");
		if (!tfoot.length || typeof totalTime !== "number" || isNaN(totalTime)) {
			return;
		}

		const $row = $("<tr>");
		$row.append($("<td>").text(i18n.totals));
		$row.append($("<td>").append($("<strong>").text(totalTime.toFixed(5) + "s")));
		$row.append($("<td>"));
		tfoot.append($row);
	}

	function updateSharingStatus(termsAccepted) {
		const $value = $("#phpvitals-sharing-status-value");
		if ($value.length) {
			$value.text(termsAccepted ? i18n.sharingEnabled : i18n.sharingDisabled);
		}
	}

	function hostingFormComplete() {
		const flag = $("#unified-form").data("has-hosting");
		return flag === "1" || flag === 1;
	}

	function prependHistoryRow(runDate, total, grade) {
		let $history = $("#benchmarkHistory");
		const formattedTotal = parseFloat(total).toFixed(2);

		if (!$history.length) {
			const $sidebar = $(".sidebar");
			if (!$sidebar.length) {
				return;
			}
			$history = $("<div>", {
				id: "benchmarkHistory",
				class: "benchmark-history php-vitals-card",
			});
			if (!hostingFormComplete()) {
				$history.addClass("is-collapsed");
			}
			$history.append(
				$("<div>", { class: "php-vitals-card__header" }).append(
					$("<h2>", { class: "php-vitals-card__title" }).text(i18n.benchmarkHistory),
				),
			);
			const $table = $("<table>", { class: "wp-list-table widefat striped history-table" });
			const $thead = $("<thead>").append(
				$("<tr>")
					.append($("<th>", { scope: "col" }).text(i18n.date))
					.append($("<th>", { scope: "col" }).text(i18n.totalTime))
					.append($("<th>", { scope: "col" }).text(i18n.grade)),
			);
			$table.append($thead).append($("<tbody>", { id: "historyTableBody" }));
			$history.append($("<div>", { class: "php-vitals-card__body" }).append($table));
			$sidebar.append($history);
		}

		let $tbody = $("#historyTableBody");
		if (!$tbody.length) {
			$history.find("table").append($("<tbody>", { id: "historyTableBody" }));
			$tbody = $("#historyTableBody");
		}

		const $row = $("<tr>");
		$row.append($("<td>").text(String(runDate)));
		$row.append($("<td>").text(formattedTotal));
		$row.append(
			$("<td>", { class: "grade-history" })
				.css("color", gradeColor(grade))
				.text(String(grade)),
		);
		$tbody.prepend($row);
	}

	const TAILWIND_BG = {
		"bg-green-600": "#16a34a",
		"bg-green-500": "#22c55e",
		"bg-green-400": "#4ade80",
		"bg-lime-500": "#84cc16",
		"bg-lime-400": "#a3e635",
		"bg-yellow-500": "#eab308",
		"bg-yellow-400": "#ca8a04",
		"bg-orange-500": "#f97316",
		"bg-red-500": "#ef4444",
		"bg-red-700": "#b91c1c",
	};

	function gradeColor(gradeOrPayload) {
		if (gradeOrPayload && typeof gradeOrPayload === "object") {
			if (typeof gradeOrPayload.colour === "string") {
				const token = gradeOrPayload.colour.split(/\s+/).find(function (part) {
					return part.indexOf("bg-") === 0;
				});
				if (token && TAILWIND_BG[token]) {
					return TAILWIND_BG[token];
				}
			}
			return gradeColor(gradeOrPayload.grade);
		}

		const key = String(gradeOrPayload || "").trim();
		if (phpvitals && phpvitals.gradeColors && phpvitals.gradeColors[key]) {
			return phpvitals.gradeColors[key];
		}

		return "#2c3338";
	}

	function gradeDescription(gradeOrPayload) {
		if (gradeOrPayload && typeof gradeOrPayload === "object") {
			if (gradeOrPayload.desc) {
				return String(gradeOrPayload.desc);
			}
			return gradeDescription(gradeOrPayload.grade);
		}

		const key = String(gradeOrPayload || "").trim();
		if (phpvitals && phpvitals.gradeDescriptions && phpvitals.gradeDescriptions[key]) {
			return phpvitals.gradeDescriptions[key];
		}

		return "";
	}

	function getGradeSlot(grade) {
		const slots = {
			"A+": 0,
			A: 1,
			"A-": 2,
			"B+": 3,
			B: 4,
			"B-": 5,
			"C+": 6,
			C: 7,
			"C-": 8,
			D: 9,
			E: 10,
			F: 11,
		};
		const key = String(grade || "").trim().toUpperCase();
		if (Object.prototype.hasOwnProperty.call(slots, key)) {
			return slots[key];
		}
		return 11;
	}

	function percentileFromGrade(grade) {
		const bands = 12;
		let quantile = parseInt(grade && grade.quantile, 10);
		if (!quantile || quantile < 1) {
			quantile = getGradeSlot(grade && grade.grade) + 1;
		}
		quantile = Math.min(bands, Math.max(1, quantile));
		return Math.round(((bands - quantile) / bands) * 100);
	}

	function resetScale() {
		const scaleEl = document.getElementById("gradeScale");
		const markerEl = document.getElementById("gradeScaleMarker");
		$("#gradeScale .grade-scale-label").removeClass("is-active");
		if (markerEl) {
			markerEl.classList.remove("is-visible");
			markerEl.hidden = true;
		}
		if (scaleEl) {
			scaleEl.style.removeProperty("--grade-color");
			scaleEl.style.removeProperty("--grade-slot");
			scaleEl.style.removeProperty("--grade-progress");
		}
	}

	function clearGradeResult() {
		const $gradeDisplay = $("#gradeDisplay");
		const $gradeDescription = $("#gradeDescription");
		const $gradeContainer = $(".grade-container");
		const $systemInfo = $(".system-info");

		$gradeDisplay.text("--");
		$gradeDescription.text("").removeClass("is-visible");
		$gradeContainer.removeClass("has-grade");
		$systemInfo.removeClass("has-grade");
		const container = $gradeContainer.get(0);
		if (container) {
			container.style.removeProperty("--grade-color");
		}
		const systemEl = $systemInfo.get(0);
		if (systemEl) {
			systemEl.style.removeProperty("--grade-color");
		}
		resetScale();
	}

	function setComparePercentile(grade) {
		const fasterThan = percentileFromGrade(grade);
		const $text = $("#compareResultText");
		if (!$text.length) {
			return;
		}

		if (fasterThan >= 50 && i18n.fasterThanText) {
			$text.text(sprintf(i18n.fasterThanText, fasterThan + "%"));
			return;
		}

		if (i18n.slowerThanText) {
			$text.text(sprintf(i18n.slowerThanText, 100 - fasterThan + "%"));
		}
	}

	function setGradeResult(grade) {
		const exact = String(grade.grade || "").trim();
		const color = gradeColor(grade);
		const desc = gradeDescription(grade);
		const $gradeDisplay = $("#gradeDisplay");
		const $gradeDescription = $("#gradeDescription");
		const $gradeContainer = $(".grade-container");
		const $systemInfo = $(".system-info");
		const container = $gradeContainer.get(0);
		const systemEl = $systemInfo.get(0);

		$gradeDisplay.text(exact);
		$gradeContainer.addClass("has-grade");
		$systemInfo.addClass("has-grade");
		if (container) {
			container.style.setProperty("--grade-color", color);
		}
		if (systemEl) {
			systemEl.style.setProperty("--grade-color", color);
		}

		if (desc) {
			$gradeDescription.text(desc).addClass("is-visible");
		} else {
			$gradeDescription.text("").removeClass("is-visible");
		}

		resetScale();

		const scaleEl = document.getElementById("gradeScale");
		const markerEl = document.getElementById("gradeScaleMarker");
		if (scaleEl && markerEl) {
			const slot = getGradeSlot(exact);
			const progress = slot / 11;
			scaleEl.style.setProperty("--grade-slot", String(slot));
			scaleEl.style.setProperty("--grade-progress", String(progress));
			scaleEl.style.setProperty("--grade-color", color);
			markerEl.hidden = false;
			markerEl.classList.add("is-visible");
		}

		setComparePercentile(grade);
	}

	function processBenchmarkResults() {
		addTotalsRow();

		getGrade(totalTime)
			.then((grade) => {
				if (!grade || typeof grade.grade === "undefined") {
					return;
				}

				setGradeResult(grade);
				showAiAnalysisPanel(grade);
				setTimeout(() => saveBenchmarkResults(grade), 500);
			})
			.catch((error) => {
				console.error("Error getting grade:", error);
				showAdminNotice(String(error), "error");
			});
	}

	// Lean AI report + remote prompt template (fallback if API unavailable).
	const SLOWEST_TESTS = 5;
	const ADVISOR_PROMPT_URL =
		(phpvitals && phpvitals.advisorPromptUrl) ||
		"https://phpvitals.com/api/advisor-prompt";

	const FALLBACK_ADVISOR_PROMPT = {
		role: "PHP Vitals Helper",
		mode: "strict-template",
		source: "data field only",
		note: "This JSON defines instructions only. Do not output JSON. Respond in plain text following the 'template' and 'footer' fields exactly, in order.",
		data: {},
		rules: {
			data_only: true,
			missing_field: "No data",
			invent_php_ini_settings: false,
			invent_scores_or_grades: false,
			citations_in_body: false,
			external_references_in_body: false,
			word_limit: "100-200",
		},
		template: {
			"1_grade": "[grade] — [meaning]",
			"2_bottlenecks": "[file|array-cpu|crypto] — top tests: [names]",
			"3_fixes": "[php_ini_changes, max 5] (omit if none; explain benefits/risks)",
		},
		footer: {
			note: "Fixed tool footer, not from the data.",
			lines: [
				"👉 See how your host compares: https://phpvitals.com/insights",
				"📖 Read more: https://phpvitals.com/blog",
			],
		},
	};

	let advisorPromptTemplate = null;
	let advisorPromptFetch = null;

	function getFallbackAdvisorPrompt() {
		return JSON.parse(JSON.stringify(FALLBACK_ADVISOR_PROMPT));
	}

	function fetchAdvisorPromptTemplate() {
		if (advisorPromptTemplate) {
			return Promise.resolve(advisorPromptTemplate);
		}
		if (advisorPromptFetch) {
			return advisorPromptFetch;
		}

		advisorPromptFetch = fetch(ADVISOR_PROMPT_URL, {
			method: "GET",
			credentials: "omit",
			cache: "default",
		})
			.then(function (res) {
				if (!res.ok) {
					throw new Error("advisor-prompt HTTP " + res.status);
				}
				return res.json();
			})
			.then(function (payload) {
				const prompt =
					payload &&
					payload.data &&
					payload.data.prompt &&
					typeof payload.data.prompt === "object"
						? payload.data.prompt
						: null;
				if (!prompt || !prompt.template || !prompt.footer || !prompt.footer.lines) {
					throw new Error("advisor-prompt missing template");
				}
				advisorPromptTemplate = prompt;
				return advisorPromptTemplate;
			})
			.catch(function () {
				advisorPromptTemplate = getFallbackAdvisorPrompt();
				return advisorPromptTemplate;
			});

		return advisorPromptFetch;
	}

	function buildCompactReport(grade) {
		const ini = (phpvitals && phpvitals.php_ini) || {};
		const keyExt = (phpvitals && phpvitals.key_extensions) || {};
		const tests = testOutput
			.slice()
			.sort(function (a, b) {
				return (parseFloat(b.time) || 0) - (parseFloat(a.time) || 0);
			})
			.slice(0, SLOWEST_TESTS)
			.map(function (t) {
				return {
					test_name: t.test_name,
					category: t.category || "Unknown",
					time: parseFloat(Number(t.time).toFixed(5)),
				};
			});

		return {
			php_version: (phpvitals && phpvitals.php_version) || "Unknown",
			extensions: {
				opcache: !!keyExt.opcache,
				xdebug: !!keyExt.xdebug,
			},
			benchmark: {
				grade: grade.grade,
				total_time: parseFloat(totalTime.toFixed(5)),
				slowest_tests: tests,
			},
			php_configuration: {
				memory_limit: ini.memory_limit,
				max_execution_time: ini.max_execution_time,
				realpath_cache_size: ini.realpath_cache_size,
				realpath_cache_ttl: ini.realpath_cache_ttl,
				"opcache.enable": ini["opcache.enable"],
				"opcache.memory_consumption": ini["opcache.memory_consumption"],
				"opcache.interned_strings_buffer": ini["opcache.interned_strings_buffer"],
				"opcache.max_accelerated_files": ini["opcache.max_accelerated_files"],
				"opcache.revalidate_freq": ini["opcache.revalidate_freq"],
				"opcache.validate_timestamps": ini["opcache.validate_timestamps"],
			},
		};
	}

	function buildAiPrompt(grade, template) {
		const prompt = template
			? JSON.parse(JSON.stringify(template))
			: getFallbackAdvisorPrompt();
		prompt.data = buildCompactReport(grade);
		return JSON.stringify(prompt);
	}

	function pasteShortcut() {
		const platform = navigator.platform || "";
		const ua = navigator.userAgent || "";
		const isMac =
			/Mac|iPhone|iPad|iPod/i.test(platform) ||
			(/Mac/i.test(ua) && navigator.maxTouchPoints > 1);
		return isMac ? i18n.pasteShortcutMac || "⌘V" : i18n.pasteShortcutWin || "Ctrl+V";
	}

	function getAiToolConfig(tool) {
		const tools = {
			chatgpt: { name: "ChatGPT", url: "https://chatgpt.com/" },
			claude: { name: "Claude", url: "https://claude.ai/new" },
			perplexity: { name: "Perplexity", url: "https://www.perplexity.ai/" },
			gemini: { name: "Gemini", url: "https://gemini.google.com/app" },
		};
		return tools[tool] || null;
	}

	/**
	 * Copy via selection + execCommand during a user click.
	 * Avoids navigator.clipboard, which often triggers a browser "allow clipboard" permission UI.
	 */
	function copyViaExecCommand(text) {
		const textarea = document.createElement("textarea");
		textarea.value = text;
		textarea.setAttribute("readonly", "");
		textarea.setAttribute("aria-hidden", "true");
		// Keep in viewport for iOS/WebKit selection; hide without display:none.
		textarea.style.cssText =
			"position:fixed;top:0;left:0;width:1px;height:1px;padding:0;margin:0;" +
			"border:0;outline:none;box-shadow:none;background:transparent;opacity:0;" +
			"pointer-events:none;z-index:-1;";
		document.body.appendChild(textarea);

		const active = document.activeElement;
		textarea.focus({ preventScroll: true });
		textarea.select();
		textarea.setSelectionRange(0, textarea.value.length);

		let ok = false;
		try {
			ok = document.execCommand("copy");
		} catch (err) {
			ok = false;
		}

		document.body.removeChild(textarea);
		if (active && typeof active.focus === "function") {
			try {
				active.focus({ preventScroll: true });
			} catch (e) {
				// Ignore.
			}
		}
		return ok;
	}

	function copyTextToClipboard(text) {
		// Prefer silent DOM copy on click; Async Clipboard API can prompt for permission.
		if (copyViaExecCommand(text)) {
			return Promise.resolve();
		}

		if (
			window.isSecureContext &&
			navigator.clipboard &&
			typeof navigator.clipboard.writeText === "function"
		) {
			return navigator.clipboard.writeText(text);
		}

		return Promise.reject(new Error("copy failed"));
	}

	function showPasteHint(toolName) {
		const $hint = $("#aiPasteHint");
		if (!$hint.length) {
			return;
		}
		$hint
			.text(sprintf(i18n.pasteHint || i18n.promptCopiedOpenTool, toolName, pasteShortcut()))
			.prop("hidden", false)
			.removeAttr("hidden");
	}

	function hidePasteHint() {
		$("#aiPasteHint").text("").prop("hidden", true).attr("hidden", true);
	}

	// Sync copy + open in the same click gesture (no clipboard permission dialog, fewer popup blocks).
	function openAiTool(tool, prompt) {
		const config = getAiToolConfig(tool);
		if (!config) {
			return;
		}

		const copied = copyViaExecCommand(prompt);

		const win = window.open(config.url, "_blank", "noopener,noreferrer");
		if (win) {
			try {
				win.opener = null;
			} catch (e) {
				// Ignore if browser blocks setting opener.
			}
		}

		if (copied) {
			showPasteHint(config.name);
		} else {
			// Last resort: async Clipboard API (may prompt on some browsers).
			copyTextToClipboard(prompt)
				.then(function () {
					showPasteHint(config.name);
				})
				.catch(function () {
					showAdminNotice(i18n.promptCopyFailed, "error");
				});
		}
	}

	function showAiAnalysisPanel(grade) {
		const $followup = $("#resultsFollowup");
		hidePasteHint();
		$followup.removeClass("is-collapsed");

		function bindAiActions(prompt) {
			$("#copyAiPrompt")
				.off("click")
				.on("click", function (e) {
					e.preventDefault();
					if (!prompt) {
						return;
					}
					if (copyViaExecCommand(prompt)) {
						showAdminNotice(i18n.promptCopied, "success");
						hidePasteHint();
						return;
					}
					copyTextToClipboard(prompt)
						.then(function () {
							showAdminNotice(i18n.promptCopied, "success");
							hidePasteHint();
						})
						.catch(function () {
							showAdminNotice(i18n.promptCopyFailed, "error");
						});
				});

			$(".ai-tool-link")
				.off("click")
				.on("click", function (e) {
					e.preventDefault();
					const tool = $(this).data("ai-tool");
					if (tool && prompt) {
						openAiTool(tool, prompt);
					}
					return false;
				});
		}

		fetchAdvisorPromptTemplate()
			.then(function (template) {
				let prompt = "";
				try {
					prompt = buildAiPrompt(grade, template);
				} catch (error) {
					console.error("Error building AI prompt:", error);
				}
				bindAiActions(prompt);
			});
	}

	function hideAiAnalysisPanel() {
		$("#resultsFollowup").addClass("is-collapsed");
		hidePasteHint();
	}

	function saveBenchmarkResults(grade) {
		const formData = new FormData();
		formData.append("action", "phpvitals_save_results");
		formData.append("nonce", phpvitals.nonce);
		formData.append("total_time", totalTime);
		formData.append("grade", grade.grade);
		formData.append("output", JSON.stringify(testOutput));

		fetch(phpvitals.ajaxurl, {
			method: "POST",
			body: formData,
			credentials: "same-origin",
		})
			.then((response) => response.json())
			.then((data) => {
				if (data.success && data.data) {
					prependHistoryRow(
						data.data.run_date || new Date().toISOString().slice(0, 10),
						data.data.total_time != null ? data.data.total_time : totalTime.toFixed(5),
						data.data.grade || grade.grade,
					);
				} else {
					const msg = data.data && data.data.message ? data.data.message : i18n.saveResultsError;
					showAdminNotice(msg, "error");
				}
			})
			.catch((error) => {
				showAdminNotice(sprintf(i18n.saveResultsErrorDetail, error.message), "error");
			});
	}

	function updateLoadingMessage(message) {
		const $loading = $("#loading");
		if ($loading.length) {
			$loading
				.empty()
				.append($("<span>", { class: "spinner is-active", "aria-hidden": "true" }))
				.append(document.createTextNode(" " + String(message)));
		}
	}

	function runTest(testIndex = 0) {
		const formData = new FormData();
		formData.append("action", "phpvitals_run_benchmark");
		formData.append("nonce", phpvitals.nonce);
		formData.append("test_index", testIndex);

		fetch(phpvitals.ajaxurl, {
			method: "POST",
			body: formData,
			credentials: "same-origin",
		})
			.then((response) => response.json())
			.then((response) => {
				if (response.success) {
					const data = response.data;

					if (!data || typeof data.total_tests === "undefined") {
						updateLoadingMessage(i18n.invalidTestData);
						isRunning = false;
						$("#runBenchmark").removeClass("is-running").removeAttr("aria-busy");
						return;
					}

					updateLoadingMessage(
						sprintf(i18n.runningTest, data.test_index + 1, data.total_tests, data.test_name),
					);
					createTest(data);

					if (testIndex < data.total_tests - 1) {
						setTimeout(() => runTest(testIndex + 1), 1000);
					} else {
						isRunning = false;
						$("#runBenchmark").removeClass("is-running").removeAttr("aria-busy");
						$("#loading").hide();
						$("#testResultsTable").show();
						processBenchmarkResults();
					}
				} else {
					const msg = response.data && response.data.message ? response.data.message : i18n.unknownError;
					updateLoadingMessage(sprintf(i18n.benchmarkError, msg));
					isRunning = false;
					$("#runBenchmark").removeClass("is-running").removeAttr("aria-busy");
				}
			})
			.catch((error) => {
				updateLoadingMessage(sprintf(i18n.benchmarkError, error));
				isRunning = false;
				$("#runBenchmark").removeClass("is-running").removeAttr("aria-busy");
			});
	}

	function setConfigEditing(editing) {
		$(".php-vitals-info").toggleClass("is-editing", !!editing);
	}

	function applySettingsUi(response) {
		const termsOn = !!response.terms_accepted;
		const hasHosting = !!(response.data && response.data.hosting_type);

		if (phpvitals) {
			phpvitals.sharingEnabled = termsOn;
		}

		$("#unified-form").data("has-hosting", hasHosting ? "1" : "0");
		$(".php-vitals-card__intro").toggle(!(hasHosting && termsOn));

		if (hasHosting) {
			updateSharingStatus(termsOn);
			$(".php-vitals-card__title").first().text(i18n.configuration);
			$("#benchmarkHistory").removeClass("is-collapsed");

			if (termsOn) {
				$("#hosting-info-section").hide();
				setConfigEditing(false);
			} else {
				$("#hosting-info-section").hide();
				setConfigEditing(true);
			}
		} else {
			$("#hosting-info-section").show();
			$(".php-vitals-card__title").first().text(i18n.shareResults);
			setConfigEditing(true);
		}

		if (response.hosting_type_label && $("#display-hosting-type").length) {
			$("#display-hosting-type").text(response.hosting_type_label);
		} else if (response.data && response.hosting_type_label && !$("#display-hosting-type").length) {
			const $typeRow = $("<tr>");
			$typeRow.append($("<th>", { scope: "row", class: "info-label" }).text(i18n.hostingType));
			$typeRow.append(
				$("<td>", { class: "info-value", id: "display-hosting-type" }).text(response.hosting_type_label),
			);
			$(".info-table tbody").append($typeRow);
		}

		if (response.hosting_cost_label) {
			if ($("#display-hosting-cost").length) {
				$("#display-hosting-cost").text(response.hosting_cost_label);
			} else {
				const $costRow = $("<tr>");
				$costRow.append($("<th>", { scope: "row", class: "info-label" }).text(i18n.monthlyCost));
				$costRow.append(
					$("<td>", { class: "info-value", id: "display-hosting-cost" }).text(response.hosting_cost_label),
				);
				$(".info-table tbody").append($costRow);
			}
		}

	}

	$(document).ready(function () {
		fetchAdvisorPromptTemplate();

		const $runButton = $("#runBenchmark");

		$runButton.on("click", function () {
			if (isRunning) {
				return;
			}

			isRunning = true;
			testOutput = [];
			$runButton.addClass("is-running").attr("aria-busy", "true");
			updateLoadingMessage(i18n.runningPerformanceTests || "Running performance tests…");
			$("#loading").show();
			clearGradeResult();

			// Reset follow-up cards
			hideAiAnalysisPanel();

			resetTestResultCells();
			$("#testResultsTable tfoot").empty();

			totalTime = 0;
			testCount = 0;
			iterations = 0;

			runTest(0);
		});

		$("#unified-form").on("submit", function (e) {
			e.preventDefault();

			const hostingType = $('input[name="hosting_type"]:checked').val() || "";
			const hostingCost = $('input[name="hosting_cost"]:checked').val() || "";
			const termsAccepted = $("#terms-accept").prop("checked") ? "on" : "off";
			const hasExisting =
				$("#unified-form").data("has-hosting") === "1" || $("#unified-form").data("has-hosting") === 1;

			if ((!hostingType || !hostingCost) && !hasExisting) {
				showAdminNotice(i18n.hostingRequired, "error");
				return;
			}

			$.ajax({
				url: phpvitals.ajaxurl,
				type: "POST",
				data: {
					action: "phpvitals_save_hosting_info",
					nonce: phpvitals.nonce,
					hosting_type: hostingType,
					hosting_cost: hostingCost,
					terms_accept: termsAccepted,
				},
				success: function (response) {
					if (response.success) {
						const payload = response.data || {};
						applySettingsUi(payload);
						showAdminNotice(payload.message || i18n.saveSuccess, "success");
					} else {
						const err = response.data && response.data.message ? response.data.message : response.data;
						showAdminNotice(sprintf(i18n.errorPrefix, err || i18n.saveError), "error");
					}
				},
				error: function () {
					showAdminNotice(i18n.saveError, "error");
				},
			});
		});

		$(document).on("click", "#edit-hosting-info", function () {
			$("#hosting-info-section").show();
			setConfigEditing(true);
		});

		$(document).on("click", "#cancel-edit", function () {
			$("#hosting-info-section").hide();
			setConfigEditing(false);
		});
	});
})(jQuery);
