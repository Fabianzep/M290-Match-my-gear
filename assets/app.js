// FindMyGear – kleines JavaScript für Komfortfunktionen.
// Die Seite funktioniert auch ohne JavaScript (Formulare werden normal abgeschickt).
document.documentElement.classList.add('js');

document.addEventListener('DOMContentLoaded', () => {
  // Mobile Navigation ein-/ausklappen
  const toggle = document.querySelector('.nav-toggle');
  const nav = document.getElementById('hauptnavigation');
  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      const offen = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(offen));
    });
  }

  // Sicherheitsabfrage vor dem Löschen
  document.querySelectorAll('form.js-confirm').forEach((form) => {
    form.addEventListener('submit', (ev) => {
      if (!window.confirm(form.dataset.confirm || 'Wirklich ausführen?')) ev.preventDefault();
    });
  });

  // Auswahlfeld sendet das Formular direkt ab
  document.querySelectorAll('select.js-autosubmit').forEach((sel) => {
    sel.addEventListener('change', () => sel.form.submit());
  });

  // Produktformular: nur die Felder der gewählten Kategorie anzeigen
  const kategorie = document.querySelector('.js-kategorie');
  if (kategorie) {
    const zeigen = () => {
      const wert = kategorie.querySelector('input:checked')?.value;
      document.querySelectorAll('.subtyp').forEach((box) => { box.hidden = box.dataset.kategorie !== wert; });
    };
    kategorie.addEventListener('change', zeigen);
    zeigen();
  }

  // Live-Filter für Tabellen (clientseitig)
  document.querySelectorAll('.js-tablefilter').forEach((input) => {
    const tabelle = document.getElementById(input.dataset.target);
    if (!tabelle) return;
    input.addEventListener('input', () => {
      const text = input.value.trim().toLowerCase();
      tabelle.querySelectorAll('tbody tr').forEach((tr) => {
        tr.hidden = text !== '' && !tr.textContent.toLowerCase().includes(text);
      });
    });
  });
});
