document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('doctor-settings-root');
    if (!root || typeof window.flatpickr !== 'function') return;

    const workingDays = JSON.parse(root.dataset.workingDays || '{}');
    const dayMap = { Sunday: 0, Monday: 1, Tuesday: 2, Wednesday: 3, Thursday: 4, Friday: 5, Saturday: 6 };
    const enabledDays = Object.keys(workingDays).map((day) => dayMap[day]).filter((v) => Number.isInteger(v));

    const commonConfig = {
        enableTime: true,
        time_24hr: true,
        dateFormat: 'Y-m-d H:i',
        minDate: 'today',
        disable: [
            (date) => !enabledDays.includes(date.getDay()),
        ],
    };

    window.flatpickr('#timeoff-start', commonConfig);
    window.flatpickr('#timeoff-end', commonConfig);
});
