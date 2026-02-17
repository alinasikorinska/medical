document.addEventListener('DOMContentLoaded', function () {
    if (typeof window.flatpickr !== 'function') return;

    const modal = document.getElementById('appointment-modal');
    const form = document.getElementById('appointment-edit-form');
    const editPatient = document.getElementById('edit-patient');
    const editDoctor = document.getElementById('edit-doctor');
    const editDate = document.getElementById('edit-date');
    const editTime = document.getElementById('edit-time');
    const editStatus = document.getElementById('edit-status');
    const updateUrlTemplate = '/admin/appointments/__ID__';

    if (!modal || !form || !editDoctor || !editDate || !editTime || !editStatus || !editPatient) return;

    let currentAppointmentId = null;
    let currentAppointmentTime = null;
    let currentAppointmentDate = null;
    let datePickerInstance = null;

    function closeEditModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
    window.closeEditModal = closeEditModal;

    function setTimeOptions(slots, selectedTime) {
        editTime.innerHTML = '';
        if (!slots || slots.length === 0) {
            editTime.innerHTML = '<option value="">No available slots</option>';
            if (selectedTime) {
                const option = document.createElement('option');
                option.value = selectedTime;
                option.textContent = `${selectedTime} (current)`;
                editTime.appendChild(option);
                editTime.value = selectedTime;
            }
            return;
        }

        slots.forEach((slot) => {
            const option = document.createElement('option');
            option.value = slot;
            option.textContent = slot;
            editTime.appendChild(option);
        });

        if (selectedTime && slots.includes(selectedTime)) {
            editTime.value = selectedTime;
        } else if (selectedTime && !slots.includes(selectedTime)) {
            const option = document.createElement('option');
            option.value = selectedTime;
            option.textContent = `${selectedTime} (current)`;
            editTime.appendChild(option);
            editTime.value = selectedTime;
        }
    }

    function getWorkingDaysForSelectedDoctor() {
        const selected = editDoctor.options[editDoctor.selectedIndex];
        if (!selected || !selected.dataset.workingDays) return [];
        try {
            return JSON.parse(selected.dataset.workingDays);
        } catch {
            return [];
        }
    }

    function getBlockedDatesForSelectedDoctor() {
        const selected = editDoctor.options[editDoctor.selectedIndex];
        if (!selected || !selected.dataset.blockedDates) return [];
        try {
            return JSON.parse(selected.dataset.blockedDates);
        } catch {
            return [];
        }
    }

    function toDayIndex(dayName) {
        const map = {
            Sunday: 0,
            Monday: 1,
            Tuesday: 2,
            Wednesday: 3,
            Thursday: 4,
            Friday: 5,
            Saturday: 6,
        };
        return map[dayName];
    }

    function formatDateYmd(date) {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function initDatePicker(selectedDate = null) {
        if (datePickerInstance) {
            datePickerInstance.destroy();
            datePickerInstance = null;
        }

        const workingDayIndexes = getWorkingDaysForSelectedDoctor().map(toDayIndex).filter((idx) => Number.isInteger(idx));
        const blockedDates = new Set(getBlockedDatesForSelectedDoctor());

        datePickerInstance = window.flatpickr(editDate, {
            dateFormat: 'Y-m-d',
            minDate: 'today',
            defaultDate: selectedDate || null,
            disable: [
                (date) => {
                    const ymd = formatDateYmd(date);
                    if (currentAppointmentDate && ymd === currentAppointmentDate) return false;
                    return !workingDayIndexes.includes(date.getDay()) || blockedDates.has(ymd);
                },
            ],
            allowInput: false,
            onChange: function () {
                currentAppointmentTime = null;
                loadSlots();
            },
        });
    }

    function isSelectedDateAllowed() {
        if (!editDate.value) return false;
        const selectedDate = new Date(`${editDate.value}T00:00:00`);
        const dayName = selectedDate.toLocaleDateString('en-US', { weekday: 'long' });
        const workingDays = getWorkingDaysForSelectedDoctor();
        const blockedDates = getBlockedDatesForSelectedDoctor();
        const isBlocked = blockedDates.includes(editDate.value) && editDate.value !== currentAppointmentDate;
        return workingDays.includes(dayName) && !isBlocked;
    }

    function loadSlots() {
        const doctorId = editDoctor.value;
        const date = editDate.value;
        if (!doctorId || !date || !currentAppointmentId) {
            setTimeOptions([], null);
            return;
        }
        if (!isSelectedDateAllowed()) {
            setTimeOptions([], null);
            return;
        }
        editTime.innerHTML = '<option value="">Loading slots...</option>';
        fetch(`/doctors/${doctorId}/slots?date=${date}&exclude_appointment=${currentAppointmentId}`)
            .then((res) => res.json())
            .then((slots) => setTimeOptions(slots, currentAppointmentTime))
            .catch(() => setTimeOptions([], currentAppointmentTime));
    }

    function openEditModal(appointment) {
        currentAppointmentId = appointment.id;
        currentAppointmentTime = appointment.time;
        currentAppointmentDate = appointment.date || null;

        form.action = updateUrlTemplate.replace('__ID__', String(appointment.id));
        editPatient.value = appointment.patient || '';
        editDoctor.value = String(appointment.doctor_id || '');
        editDate.value = appointment.date || '';
        editStatus.value = appointment.status || 'created';
        initDatePicker(appointment.date || null);

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        loadSlots();
    }
    window.openEditModal = openEditModal;

    editDoctor.addEventListener('change', function () {
        currentAppointmentTime = null;
        const keepCurrentDate = isSelectedDateAllowed() ? editDate.value : null;
        initDatePicker(keepCurrentDate);
        if (!keepCurrentDate) editDate.value = '';
        loadSlots();
    });

    const addModal = document.getElementById('add-appointment-modal');
    const addForm = document.getElementById('appointment-add-form');
    const addDoctor = document.getElementById('add-doctor');
    const addDate = document.getElementById('add-date');
    const addTime = document.getElementById('add-time');
    let addDatePickerInstance = null;

    function openAddModal() {
        if (!addModal || !addForm || !addDate || !addTime) return;
        const preserveValues = addModal.dataset.openOnLoad === '1';
        if (!preserveValues) {
            addForm.reset();
        }
        addTime.innerHTML = '<option value="">Select doctor and date</option>';
        addDate.disabled = true;
        addTime.disabled = true;
        if (addDatePickerInstance) {
            addDatePickerInstance.destroy();
            addDatePickerInstance = null;
        }
        addModal.classList.remove('hidden');
        addModal.classList.add('flex');
    }
    window.openAddModal = openAddModal;

    function closeAddModal() {
        if (!addModal) return;
        addModal.classList.add('hidden');
        addModal.classList.remove('flex');
    }
    window.closeAddModal = closeAddModal;

    function getWorkingDaysForAddDoctor() {
        const selected = addDoctor?.options[addDoctor.selectedIndex];
        if (!selected || !selected.dataset.workingDays) return [];
        try {
            return JSON.parse(selected.dataset.workingDays);
        } catch {
            return [];
        }
    }

    function getBlockedDatesForAddDoctor() {
        const selected = addDoctor?.options[addDoctor.selectedIndex];
        if (!selected || !selected.dataset.blockedDates) return [];
        try {
            return JSON.parse(selected.dataset.blockedDates);
        } catch {
            return [];
        }
    }

    function initAddDatePicker() {
        if (!addDate) return;
        if (addDatePickerInstance) addDatePickerInstance.destroy();

        const workingDayIndexes = getWorkingDaysForAddDoctor().map(toDayIndex).filter((idx) => Number.isInteger(idx));
        const blockedDates = new Set(getBlockedDatesForAddDoctor());

        addDatePickerInstance = window.flatpickr(addDate, {
            dateFormat: 'Y-m-d',
            minDate: 'today',
            disable: [
                (date) => !workingDayIndexes.includes(date.getDay()) || blockedDates.has(formatDateYmd(date)),
            ],
            onChange: function () {
                loadAddSlots();
            },
        });
        addDate.disabled = false;
    }

    function loadAddSlots() {
        const doctorId = addDoctor?.value;
        const date = addDate?.value;
        if (!addTime) return;
        if (!doctorId || !date) {
            addTime.innerHTML = '<option value="">Select date first</option>';
            addTime.disabled = true;
            return;
        }
        addTime.disabled = false;
        addTime.innerHTML = '<option value="">Loading...</option>';
        fetch(`/doctors/${doctorId}/slots?date=${date}`)
            .then((res) => res.json())
            .then((slots) => {
                addTime.innerHTML = '';
                if (Array.isArray(slots) && slots.length > 0) {
                    slots.forEach((slot) => {
                        const option = document.createElement('option');
                        option.value = slot;
                        option.textContent = slot;
                        addTime.appendChild(option);
                    });
                } else {
                    addTime.innerHTML = '<option value="">No slots available</option>';
                }
            })
            .catch(() => {
                addTime.innerHTML = '<option value="">Error loading slots</option>';
            });
    }

    if (addDoctor) {
        addDoctor.addEventListener('change', function () {
            if (this.value) {
                initAddDatePicker();
                if (addDate) addDate.value = '';
                if (addTime) {
                    addTime.innerHTML = '<option value="">Select date</option>';
                    addTime.disabled = true;
                }
            } else {
                if (addDatePickerInstance) addDatePickerInstance.destroy();
                if (addDate) addDate.disabled = true;
                if (addTime) addTime.disabled = true;
            }
        });
    }

    if (addModal && addModal.dataset.openOnLoad === '1') {
        openAddModal();
        if (addDoctor?.value) {
            initAddDatePicker();
            if (addDate?.value) {
                loadAddSlots();
            }
        }
    }

    const selectAllCheckbox = document.getElementById('select-all-appointments');
    const bulkDeleteBtn = document.getElementById('bulk-delete-btn');
    const bulkDeleteForm = document.getElementById('bulk-delete-form');
    const bulkDeleteInputs = document.getElementById('bulk-delete-inputs');

    function getAppointmentCheckboxes() {
        return Array.from(document.querySelectorAll('.appointment-checkbox'));
    }

    function updateBulkDeleteState() {
        const checkboxes = getAppointmentCheckboxes();
        const checkedCount = checkboxes.filter((box) => box.checked).length;
        if (bulkDeleteBtn) {
            bulkDeleteBtn.disabled = checkedCount === 0;
        }
        if (selectAllCheckbox) {
            selectAllCheckbox.checked = checkedCount > 0 && checkedCount === checkboxes.length;
            selectAllCheckbox.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
        }
    }

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function () {
            getAppointmentCheckboxes().forEach((box) => {
                box.checked = selectAllCheckbox.checked;
            });
            updateBulkDeleteState();
        });
    }

    getAppointmentCheckboxes().forEach((box) => {
        box.addEventListener('change', updateBulkDeleteState);
    });
    updateBulkDeleteState();

    window.submitBulkDelete = function submitBulkDelete() {
        const selectedIds = getAppointmentCheckboxes()
            .filter((box) => box.checked)
            .map((box) => box.value);

        if (selectedIds.length === 0) {
            return;
        }

        if (!confirm('Delete selected appointments? This action cannot be undone.')) {
            return;
        }

        if (!bulkDeleteForm || !bulkDeleteInputs) {
            return;
        }

        bulkDeleteInputs.innerHTML = '';
        selectedIds.forEach((id) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'appointment_ids[]';
            input.value = id;
            bulkDeleteInputs.appendChild(input);
        });

        bulkDeleteForm.submit();
    };
});
