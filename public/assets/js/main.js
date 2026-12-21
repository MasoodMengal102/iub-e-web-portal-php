/**
 * IUB & E Web Portal - Main Client Script
 * Handles dynamic role-fields toggle, live marks calculation, and attendance batch selection.
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Role-based field switcher for Registration Form
    const roleSelect = document.getElementById('roleSelect');
    const studentFields = document.getElementById('studentFields');
    const teacherFields = document.getElementById('teacherFields');

    function updateRoleFields() {
        if (!roleSelect) return;
        const selectedRole = roleSelect.value;
        if (selectedRole === 'student') {
            if (studentFields) studentFields.style.display = 'block';
            if (teacherFields) teacherFields.style.display = 'none';
        } else if (selectedRole === 'teacher') {
            if (studentFields) studentFields.style.display = 'none';
            if (teacherFields) teacherFields.style.display = 'block';
        } else {
            if (studentFields) studentFields.style.display = 'none';
            if (teacherFields) teacherFields.style.display = 'none';
        }
    }

    if (roleSelect) {
        roleSelect.addEventListener('change', updateRoleFields);
        updateRoleFields();
    }

    // 2. Attendance "Mark All Present" / "Mark All Absent" Quick Toggles
    const btnAllPresent = document.getElementById('btnAllPresent');
    const btnAllAbsent = document.getElementById('btnAllAbsent');

    if (btnAllPresent) {
        btnAllPresent.addEventListener('click', function () {
            document.querySelectorAll('input[type="radio"][value="present"]').forEach(r => r.checked = true);
        });
    }

    if (btnAllAbsent) {
        btnAllAbsent.addEventListener('click', function () {
            document.querySelectorAll('input[type="radio"][value="absent"]').forEach(r => r.checked = true);
        });
    }

    // 3. Live Marks & Grade Calculation in Marks Entry Page
    const marksRows = document.querySelectorAll('.marks-entry-row');
    marksRows.forEach(row => {
        const midInput = row.querySelector('.input-mid');
        const finalInput = row.querySelector('.input-final');
        const assignInput = row.querySelector('.input-assign');
        const totalDisplay = row.querySelector('.display-total');
        const gradeBadge = row.querySelector('.display-grade');

        function recalculate() {
            if (!midInput || !finalInput || !assignInput) return;
            const mid = parseFloat(midInput.value) || 0;
            const final = parseFloat(finalInput.value) || 0;
            const assign = parseFloat(assignInput.value) || 0;

            const total = (mid + final + assign).toFixed(2);
            if (totalDisplay) totalDisplay.textContent = total;

            let grade = 'F';
            let badgeClass = 'badge-grade-f';

            if (total >= 80.0) {
                grade = 'A';
                badgeClass = 'badge-grade-a';
            } else if (total >= 70.0) {
                grade = 'B';
                badgeClass = 'badge-grade-b';
            } else if (total >= 60.0) {
                grade = 'C';
                badgeClass = 'badge-grade-c';
            } else if (total >= 50.0) {
                grade = 'D';
                badgeClass = 'badge-grade-d';
            }

            if (gradeBadge) {
                gradeBadge.textContent = grade;
                gradeBadge.className = 'badge badge-iub ' + badgeClass;
            }
        }

        if (midInput) midInput.addEventListener('input', recalculate);
        if (finalInput) finalInput.addEventListener('input', recalculate);
        if (assignInput) assignInput.addEventListener('input', recalculate);
    });

    // 4. Auto-dismiss alerts after 6 seconds
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 6000);
    });
    // 5. Confirm before submitting forms/buttons marked data-confirm="..."
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (event) {
            if (!window.confirm(el.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });
});


document.addEventListener('DOMContentLoaded', function () {
    // 6. Academia UI: mobile sidebar toggle
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function () {
            document.body.classList.toggle('sidebar-open');
        });
    }
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function () {
            document.body.classList.remove('sidebar-open');
        });
    }
    document.querySelectorAll('.sidebar .nav-link').forEach(function (link) {
        link.addEventListener('click', function () {
            document.body.classList.remove('sidebar-open');
        });
    });

    // 7. Academia UI: top-bar search filters cards, list items and table rows
    const pageSearch = document.getElementById('pageSearch');
    if (pageSearch) {
        const main = document.querySelector('.content-area');
        const note = document.createElement('div');
        note.className = 'search-empty-note';
        note.textContent = 'No matches on this page. Clear the search to see everything again.';
        if (main) main.appendChild(note);

        pageSearch.addEventListener('input', function () {
            const q = pageSearch.value.trim().toLowerCase();
            if (!main) return;
            const items = main.querySelectorAll(
                '.card, .list-group-item, tbody tr'
            );
            let visible = 0;
            items.forEach(function (item) {
                const match = q === '' || item.textContent.toLowerCase().includes(q);
                item.classList.toggle('search-hidden', !match);
                if (match) visible++;
            });
            note.classList.toggle('show', q !== '' && visible === 0);
        });
    }
});
