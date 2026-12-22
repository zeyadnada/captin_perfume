(function () {
    function selectedValue(picker) {
        const checked = picker.querySelector('.review-star-picker__input:checked');

        return checked ? Number(checked.value) : 0;
    }

    function paint(picker, value) {
        picker.querySelectorAll('[data-star-value]').forEach(function (star) {
            star.classList.toggle('de-active', Number(star.dataset.starValue) > value);
        });
    }

    document.querySelectorAll('[data-review-star-picker]').forEach(function (picker) {
        paint(picker, selectedValue(picker));

        picker.querySelectorAll('.review-star-picker__option').forEach(function (option) {
            option.addEventListener('mouseenter', function () {
                const star = option.querySelector('[data-star-value]');
                paint(picker, Number(star.dataset.starValue));
            });
        });

        picker.addEventListener('mouseleave', function () {
            paint(picker, selectedValue(picker));
        });

        picker.addEventListener('change', function () {
            paint(picker, selectedValue(picker));
        });
    });
})();
