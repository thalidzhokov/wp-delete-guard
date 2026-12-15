(function () {
	function syncRow(select) {
		var row = select.closest("tr");
		if (!row) {
			return;
		}
		var cb = row.querySelector("input[type=checkbox]");
		if (!cb) {
			return;
		}
		var enable = select.value === "block_delete";
		cb.disabled = !enable;
		if (!enable) {
			cb.checked = false;
		}
	}

	document.querySelectorAll(".delete-guard-mode").forEach(function (el) {
		el.addEventListener("change", function () {
			syncRow(el);
		});
		syncRow(el);
	});

	var purge = document.getElementById("thalidzhokov-cdp-purge");
	if (!purge) {
		return;
	}
	purge.addEventListener("submit", function (event) {
		var message = purge.getAttribute("data-confirm");
		if (message && !window.confirm(message)) {
			event.preventDefault();
		}
	});
})();
