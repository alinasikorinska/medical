// On a phone the booking form is far down the page, so bring its message into view.
window.addEventListener('load', function () {
    const message = document.querySelector('[data-flash-message]');
    if (!message) return;

    const box = message.getBoundingClientRect();
    if (box.top < 0 || box.bottom > window.innerHeight) {
        message.scrollIntoView({ block: 'center' });
    }
});

document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('doctor-profile-root');
    if (!root || typeof window.flatpickr !== 'function') return;

    const doctorId = root.dataset.doctorId;
    const workingDays = JSON.parse(root.dataset.workingDays || '{}');
    const blockedDates = JSON.parse(root.dataset.blockedDates || '[]');
    const blockedDateSet = new Set(blockedDates);
    const dayMap = { Sunday: 0, Monday: 1, Tuesday: 2, Wednesday: 3, Thursday: 4, Friday: 5, Saturday: 6 };
    const enabledDays = Object.keys(workingDays).map((day) => dayMap[day]);
    const timeSelect = document.getElementById('time_slot_container');
    const dateInput = document.getElementById('date_picker');

    if (!doctorId || !timeSelect || !dateInput) return;

    const formatDateYmd = (date) => {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    };

    // previousTime is the time picked before the form was sent back with an error.
    const loadSlots = (dateStr, previousTime = '') => {
        timeSelect.innerHTML = '<option>Loading slots...</option>';
        timeSelect.disabled = true;

        fetch(`/doctors/${doctorId}/slots?date=${dateStr}`)
            .then((response) => response.json())
            .then((slots) => {
                timeSelect.innerHTML = '';
                if (!Array.isArray(slots) || slots.length === 0) {
                    timeSelect.innerHTML = '<option value="">No slots available</option>';
                    return;
                }

                // That time is gone: make the patient choose again instead of picking one for them.
                if (previousTime && !slots.includes(previousTime)) {
                    timeSelect.innerHTML = '<option value="">Select another time</option>';
                }

                slots.forEach((slot) => {
                    const option = document.createElement('option');
                    option.value = slot;
                    option.textContent = slot;
                    option.selected = slot === previousTime;
                    timeSelect.appendChild(option);
                });
                timeSelect.disabled = false;
                timeSelect.classList.remove('bg-gray-100', 'cursor-not-allowed');
                timeSelect.classList.add('bg-gray-50');
            })
            .catch(() => {
                timeSelect.innerHTML = '<option value="">Failed to load slots</option>';
            });
    };

    const picker = window.flatpickr(dateInput, {
        minDate: 'today',
        disable: [function (date) {
            const ymd = formatDateYmd(date);
            return !enabledDays.includes(date.getDay()) || blockedDateSet.has(ymd);
        }],
        dateFormat: 'Y-m-d',
        onChange: function (_selectedDates, dateStr) {
            loadSlots(dateStr);
        },
    });

    // After an error the date is already filled in, so load its slots straight away.
    if (picker.selectedDates.length > 0) {
        loadSlots(dateInput.value, timeSelect.dataset.oldTime);
    } else {
        dateInput.value = '';
    }
});
