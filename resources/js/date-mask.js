export function maskFrenchDate(event) {
    const digits = event.target.value.replace(/\D/g, '').slice(0, 8);
    let formatted = digits;

    if (digits.length > 4) {
        formatted = digits.slice(0, 2) + '/' + digits.slice(2, 4) + '/' + digits.slice(4);
    } else if (digits.length > 2) {
        formatted = digits.slice(0, 2) + '/' + digits.slice(2);
    }

    event.target.value = formatted;
}

export function syncDatePicker(textId, pickerId) {
    const text = document.getElementById(textId);
    const picker = document.getElementById(pickerId);
    const match = text.value.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
    picker.value = match ? `${match[3]}-${match[2]}-${match[1]}` : '';

    if (typeof picker.showPicker === 'function') {
        picker.showPicker();
    } else {
        picker.focus();
    }
}

export function applyPickedDate(event, textId) {
    const [year, month, day] = event.target.value.split('-');

    if (year && month && day) {
        document.getElementById(textId).value = `${day}/${month}/${year}`;
    }
}
