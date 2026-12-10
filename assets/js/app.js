/**
 * Small progressive enhancements (the site works without JavaScript).
 */
document.addEventListener('DOMContentLoaded', function () {

    // Ask before destructive actions: <button data-confirm="Are you sure?">
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (event) {
            if (!window.confirm(el.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    // Instant table search: <input data-table-filter="#tableId">
    document.querySelectorAll('[data-table-filter]').forEach(function (input) {
        var table = document.querySelector(input.getAttribute('data-table-filter'));
        if (!table) { return; }
        input.addEventListener('input', function () {
            var term = input.value.toLowerCase();
            table.querySelectorAll('tbody tr').forEach(function (row) {
                row.style.display = row.textContent.toLowerCase().indexOf(term) > -1 ? '' : 'none';
            });
        });
    });

    // Live fee preview on payment forms: <input data-fee-preview="#targetId">
    document.querySelectorAll('[data-fee-preview]').forEach(function (input) {
        var target = document.querySelector(input.getAttribute('data-fee-preview'));
        var update = function () {
            var amount = parseFloat(input.value) || 0;
            // mirrors fn_platform_fee() in the database
            var rate = amount <= 1000 ? 0.10 : (amount <= 5000 ? 0.08 : 0.05);
            var fee = Math.round(amount * rate * 100) / 100;
            target.textContent = amount > 0
                ? 'Platform fee ' + (rate * 100) + '%: $' + fee.toFixed(2) + ' - freelancer receives $' + (amount - fee).toFixed(2)
                : '';
        };
        input.addEventListener('input', update);
        update();
    });
});
