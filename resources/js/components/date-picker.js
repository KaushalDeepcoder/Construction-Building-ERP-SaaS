import flatpickr from "flatpickr";

export function initDatePickers(root = document) {
    if (!root || typeof root.querySelectorAll !== "function") {
        return;
    }

    const appFormat = document.querySelector('meta[name="app-date-format"]')?.content || "d/m/Y";

    root.querySelectorAll('input[type="date"]:not([data-native-date])').forEach((input) => {
        if (input._flatpickr) {
            return;
        }

        const allowClear = !input.hasAttribute("required");

        flatpickr(input, {
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: appFormat,
            allowInput: true,
            disableMobile: true,
            onReady(_selectedDates, _dateStr, instance) {
                if (instance.altInput && !instance.altInput.placeholder) {
                    instance.altInput.placeholder = input.placeholder || appFormat;
                }
                if (allowClear && instance.altInput) {
                    instance.altInput.title = "Select date";
                }
            },
        });
    });
}
