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

    if (!doctorId || !timeSelect) return;

    const formatDateYmd = (date) => {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    };

    window.flatpickr('#date_picker', {
        minDate: 'today',
        disable: [function (date) {
            const ymd = formatDateYmd(date);
            return !enabledDays.includes(date.getDay()) || blockedDateSet.has(ymd);
        }],
        dateFormat: 'Y-m-d',
        onChange: function (_selectedDates, dateStr) {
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

                    slots.forEach((slot) => {
                        const option = document.createElement('option');
                        option.value = slot;
                        option.textContent = slot;
                        timeSelect.appendChild(option);
                    });
                    timeSelect.disabled = false;
                    timeSelect.classList.remove('bg-gray-100', 'cursor-not-allowed');
                    timeSelect.classList.add('bg-gray-50');
                })
                .catch(() => {
                    timeSelect.innerHTML = '<option value="">Failed to load slots</option>';
                });
        },
    });
});
