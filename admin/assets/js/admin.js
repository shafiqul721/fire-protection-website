// ---------- Generic modal open/close ----------
// Trigger: <button data-modal-open="order-109">   Close: <button data-modal-close>
document.addEventListener("click", (e) => {
  const opener = e.target.closest("[data-modal-open]");
  if (opener) {
    const id = opener.getAttribute("data-modal-open");
    document.getElementById("modal-" + id)?.classList.add("active");
    return;
  }
  const closer = e.target.closest("[data-modal-close]");
  if (closer) {
    closer.closest(".modal-overlay")?.classList.remove("active");
    return;
  }
  // click on the dimmed backdrop itself closes it
  if (e.target.classList.contains("modal-overlay")) {
    e.target.classList.remove("active");
  }
});

// ---------- Toolbar filter chips (client-side row filter, e.g. Orders: ALL/PENDING/APPROVED) ----------
document.querySelectorAll("[data-filter-group]").forEach((group) => {
  const chips = group.querySelectorAll(".filter-chip");
  const targetSelector = group.dataset.filterTarget;
  chips.forEach((chip) => {
    chip.addEventListener("click", () => {
      chips.forEach((c) => c.classList.remove("active"));
      chip.classList.add("active");
      const filter = chip.dataset.filterValue;
      document.querySelectorAll(targetSelector).forEach((row) => {
        row.style.display =
          filter === "all" || row.dataset.status === filter ? "" : "none";
      });
    });
  });
});

// ---------- Live search filter ----------
document.querySelectorAll("[data-search-target]").forEach((input) => {
  input.addEventListener("input", () => {
    const q = input.value.trim().toLowerCase();
    document.querySelectorAll(input.dataset.searchTarget).forEach((row) => {
      row.style.display = row.textContent.toLowerCase().includes(q)
        ? ""
        : "none";
    });
  });
});

// ==================================================================
// CALENDAR (month + week view). Real events come from PHP via
// window.CALENDAR_EVENTS. Sticky notes are a lightweight, per-browser
// convenience stored in localStorage (freeform reminders — not
// synced to the database or visible to other staff).
// ==================================================================
(function () {
  const monthView = document.getElementById("cal-month-view");
  if (!monthView) return; // not on the calendar page

  const EVENTS = window.CALENDAR_EVENTS || [];
  const TODAY = new Date();
  let calCursor = new Date(TODAY);
  let calView = "month";

  const NOTES_KEY = "kaiser_admin_calendar_notes";
  function loadNotes() {
    try {
      return JSON.parse(localStorage.getItem(NOTES_KEY)) || {};
    } catch (e) {
      return {};
    }
  }
  function saveNotes(notes) {
    try {
      localStorage.setItem(NOTES_KEY, JSON.stringify(notes));
    } catch (e) {
      /* storage unavailable */
    }
  }
  let stickyNotes = loadNotes();
  let noteSeq = Date.now();
  let formState = { date: null, id: null }; // which note the open form is editing (id null = new)

  function eventsOn(dateStr) {
    return EVENTS.filter((e) => e.date === dateStr);
  }
  function dstr(d) {
    return (
      d.getFullYear() +
      "-" +
      String(d.getMonth() + 1).padStart(2, "0") +
      "-" +
      String(d.getDate()).padStart(2, "0")
    );
  }
  function sameDay(a, b) {
    return (
      a.getFullYear() === b.getFullYear() &&
      a.getMonth() === b.getMonth() &&
      a.getDate() === b.getDate()
    );
  }
  function prettyDate(ds) {
    const d = new Date(ds + "T00:00:00");
    return d.toLocaleDateString(undefined, {
      weekday: "long",
      year: "numeric",
      month: "long",
      day: "numeric",
    });
  }

  // Opens the Add/Edit modal. Pass a noteId to edit an existing reminder, or omit it to create a new one.
  window.addNote = function (dateStr, noteId) {
    formState = { date: dateStr, id: noteId ?? null };
    const modal = document.getElementById("modal-note-form");
    const titleEl = document.getElementById("note-form-title");
    const priorityEl = document.getElementById("note-form-priority");
    const descEl = document.getElementById("note-form-description");
    const deleteBtn = document.getElementById("note-form-delete");

    document.getElementById("note-form-date").textContent = prettyDate(dateStr);

    if (noteId) {
      const note = (stickyNotes[dateStr] || []).find((n) => n.id === noteId);
      document.getElementById("note-form-heading").textContent =
        "Edit Reminder";
      titleEl.value = note ? note.title : "";
      priorityEl.value = note ? note.priority : "Medium";
      descEl.value = note ? note.description : "";
      deleteBtn.style.display = "";
    } else {
      document.getElementById("note-form-heading").textContent = "Add Reminder";
      titleEl.value = "";
      priorityEl.value = "Medium";
      descEl.value = "";
      deleteBtn.style.display = "none";
    }
    modal.classList.add("active");
    titleEl.focus();
  };

  window.calSaveNoteForm = function () {
    const title = document.getElementById("note-form-title").value.trim();
    if (!title) {
      alert("Please give the reminder a title.");
      return;
    }
    const priority = document.getElementById("note-form-priority").value;
    const description = document
      .getElementById("note-form-description")
      .value.trim();
    const { date, id } = formState;

    stickyNotes[date] = stickyNotes[date] || [];
    if (id) {
      const note = stickyNotes[date].find((n) => n.id === id);
      if (note) {
        note.title = title;
        note.priority = priority;
        note.description = description;
      }
    } else {
      stickyNotes[date].push({ id: noteSeq++, title, priority, description });
    }
    saveNotes(stickyNotes);
    document.getElementById("modal-note-form").classList.remove("active");
    renderCalendar();
  };

  window.calDeleteFromForm = function () {
    const { date, id } = formState;
    if (!id) return;
    stickyNotes[date] = (stickyNotes[date] || []).filter((n) => n.id !== id);
    saveNotes(stickyNotes);
    document.getElementById("modal-note-form").classList.remove("active");
    renderCalendar();
  };

  window.deleteNote = function (dateStr, id) {
    stickyNotes[dateStr] = (stickyNotes[dateStr] || []).filter(
      (n) => n.id !== id,
    );
    saveNotes(stickyNotes);
    renderCalendar();
  };

  // ---------- Quick Add bar: pick a date up top, then Add opens the usual reminder form ----------
  const qaDate = document.getElementById("qa-date");
  if (qaDate) {
    qaDate.value = dstr(TODAY); // default to today

    window.quickAddNote = function () {
      const date = qaDate.value;
      if (!date) {
        alert("Please choose a date.");
        return;
      }
      calCursor = new Date(date + "T00:00:00"); // jump the visible month to match the chosen date
      window.addNote(date); // opens the normal Add Reminder form (title, priority, description)
    };
  }

  window.setCalView = function (v) {
    calView = v;
    document
      .getElementById("btn-view-month")
      .classList.toggle("active", v === "month");
    document
      .getElementById("btn-view-week")
      .classList.toggle("active", v === "week");
    document.getElementById("cal-month-view").style.display =
      v === "month" ? "" : "none";
    document.getElementById("cal-week-view").style.display =
      v === "week" ? "" : "none";
    renderCalendar();
  };
  window.calToday = function () {
    calCursor = new Date(TODAY);
    renderCalendar();
  };
  window.calShift = function (dir) {
    if (calView === "month") calCursor.setMonth(calCursor.getMonth() + dir);
    else calCursor.setDate(calCursor.getDate() + dir * 7);
    renderCalendar();
  };

  const MONTH_NAMES = [
    "January",
    "February",
    "March",
    "April",
    "May",
    "June",
    "July",
    "August",
    "September",
    "October",
    "November",
    "December",
  ];
  const WEEKDAY_SHORT = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];

  function renderMonth() {
    const y = calCursor.getFullYear(),
      m = calCursor.getMonth();
    document.getElementById("cal-title").textContent = MONTH_NAMES[m] + " " + y;

    const firstOfMonth = new Date(y, m, 1);
    const startDow = firstOfMonth.getDay();
    const gridStart = new Date(y, m, 1 - startDow);

    let html =
      '<div class="cal-month"><div class="cal-weekday-row">' +
      WEEKDAY_SHORT.map((w) => "<div>" + w + "</div>").join("") +
      '</div><div class="cal-month-grid">';

    for (let i = 0; i < 42; i++) {
      const d = new Date(gridStart);
      d.setDate(gridStart.getDate() + i);
      const ds = dstr(d);
      const otherMonth = d.getMonth() !== m;
      const isToday = sameDay(d, TODAY);
      const evs = eventsOn(ds);
      const notes = visibleNotes(stickyNotes[ds]);

      html +=
        '<div class="cal-day ' +
        (otherMonth ? "other-month" : "") +
        " " +
        (isToday ? "today" : "") +
        '">' +
        '<div class="cal-day-head"><span class="cal-daynum">' +
        d.getDate() +
        "</span>" +
        '<span class="cal-addnote" onclick="addNote(\'' +
        ds +
        "')\">+</span></div>";
      evs.forEach((e) => {
        html +=
          '<div class="cal-event" title="' +
          escapeAttr(e.label) +
          '">' +
          e.time +
          " " +
          escapeHtml(e.label) +
          "</div>";
      });
      if (notes.length) {
        html += '<div class="cal-day-notes">';
        notes.forEach((n) => {
          html +=
            '<div class="cal-note cal-note-' +
            n.priority.toLowerCase() +
            '" onclick="addNote(\'' +
            ds +
            "'," +
            n.id +
            ')">' +
            '<span class="cal-note-del" onclick="event.stopPropagation();deleteNote(\'' +
            ds +
            "'," +
            n.id +
            ')">×</span>' +
            "<strong>" +
            escapeHtml(n.title) +
            "</strong></div>";
        });
        html += "</div>";
      }
      html += "</div>";
    }
    html += "</div></div>";
    monthView.innerHTML = html;
  }

  function renderWeek() {
    const weekView = document.getElementById("cal-week-view");
    const d0 = new Date(calCursor);
    d0.setDate(d0.getDate() - d0.getDay());
    const days = [...Array(7)].map((_, i) => {
      const d = new Date(d0);
      d.setDate(d0.getDate() + i);
      return d;
    });
    document.getElementById("cal-title").textContent =
      MONTH_NAMES[days[0].getMonth()].slice(0, 3) +
      " " +
      days[0].getDate() +
      " – " +
      MONTH_NAMES[days[6].getMonth()].slice(0, 3) +
      " " +
      days[6].getDate() +
      ", " +
      days[6].getFullYear();

    const startHour = 8,
      endHour = 18;
    let head = '<div class="cal-week-head"><div></div>';
    days.forEach((d) => {
      const isToday = sameDay(d, TODAY);
      head +=
        '<div class="' +
        (isToday ? "today" : "") +
        '"><div class="cal-week-daylabel">' +
        WEEKDAY_SHORT[d.getDay()] +
        '</div><div class="cal-week-daynum">' +
        d.getDate() +
        "</div></div>";
    });
    head += "</div>";

    let body = '<div class="cal-week-body"><div class="cal-hour-col">';
    for (let h = startHour; h <= endHour; h++) {
      body +=
        '<div class="cal-hour-label">' +
        (h % 12 === 0 ? 12 : h % 12) +
        (h < 12 ? "am" : "pm") +
        "</div>";
    }
    body += "</div>";

    days.forEach((d) => {
      const ds = dstr(d);
      const totalHeight = (endHour - startHour + 1) * 52;
      let col =
        '<div class="cal-day-col" style="height:' + totalHeight + 'px;">';
      col +=
        '<div class="cal-week-addnote" onclick="addNote(\'' +
        ds +
        "')\">+</div>";
      for (let h = startHour; h <= endHour; h++) {
        col += '<div class="cal-hour-row"></div>';
      }
      eventsOn(ds).forEach((e) => {
        const [eh, em] = e.time.split(":").map(Number);
        const top = (eh - startHour) * 52 + (em / 60) * 52;
        col +=
          '<div class="cal-week-event" style="top:' +
          top +
          'px;height:44px;">' +
          e.time +
          "<br>" +
          escapeHtml(e.label) +
          "</div>";
      });
      visibleNotes(stickyNotes[ds]).forEach((n, idx) => {
        const top = (endHour - startHour + 1) * 52 - 60 - idx * 4;
        col +=
          '<div class="cal-note cal-note-' +
          n.priority.toLowerCase() +
          '" style="position:absolute;left:3px;right:3px;top:' +
          Math.max(top, 4) +
          'px;" onclick="addNote(\'' +
          ds +
          "'," +
          n.id +
          ')">' +
          '<span class="cal-note-del" onclick="event.stopPropagation();deleteNote(\'' +
          ds +
          "'," +
          n.id +
          ')">×</span><strong>' +
          escapeHtml(n.title) +
          "</strong></div>";
      });
      col += "</div>";
      body += col;
    });
    body += "</div>";
    weekView.innerHTML = '<div class="cal-week">' + head + body + "</div>";
  }

  function escapeHtml(str) {
    const d = document.createElement("div");
    d.textContent = str;
    return d.innerHTML;
  }
  function escapeAttr(str) {
    return String(str).replace(/"/g, "&quot;");
  }

  // Category filter driven by the CTA buttons above the calendar ('all' | 'Urgent' | 'Medium' | 'Low')
  let calFilter = "all";
  window.calSetFilter = function (f) {
    calFilter = f;
    document
      .querySelectorAll("[data-cal-filter]")
      .forEach((b) => b.classList.toggle("active", b.dataset.calFilter === f));
    renderCalendar();
  };
  const visibleNotes = (list) =>
    (list || []).filter((n) => calFilter === "all" || n.priority === calFilter);

  function renderCalendar() {
    if (calView === "month") renderMonth();
    else renderWeek();
  }
  renderCalendar();
})();

// Calendar: 3 CTA buttons in the reminder form choose the category (red / yellow / green)
document.addEventListener("DOMContentLoaded", function () {
  const sel = document.getElementById("note-form-priority"); // hidden field that holds the value
  const modal = document.getElementById("modal-note-form");
  if (!sel || !modal) return;
  const buttons = document.querySelectorAll("[data-pick-label]");
  const sync = () =>
    buttons.forEach((b) =>
      b.classList.toggle("active", b.dataset.pickLabel === sel.value),
    );
  buttons.forEach((b) =>
    b.addEventListener("click", () => {
      sel.value = b.dataset.pickLabel;
      sync();
    }),
  );
  // addNote() sets the value before opening the modal, so re-sync whenever it opens
  new MutationObserver(sync).observe(modal, {
    attributes: true,
    attributeFilter: ["class"],
  });
  sync();
});

(function () {
  function isPastDate(ymd) {
    if (!ymd) return false;
    var today = new Date();
    today.setHours(0, 0, 0, 0);
    var p = ymd.split("-");
    return new Date(p[0], p[1] - 1, p[2]) < today;
  }
  window.isPastDate = isPastDate;

  var origQuickAdd = window.quickAddNote;
  window.quickAddNote = function () {
    var d = document.getElementById("qa-date").value;
    if (isPastDate(d)) {
      alert("You cannot add a task on a past date.");
      return;
    }
    return origQuickAdd.apply(this, arguments);
  };
})();

/* Name fields: block digits and special characters as the user types. */
document.addEventListener("input", function (e) {
  var el = e.target;
  if (!el || !el.matches || !el.matches("input[data-name-field]")) return;
  var cleaned = el.value
    .replace(/[^\p{L}\p{M} .'\u2019\-]/gu, "")
    .replace(/^[^\p{L}]+/u, "");
  if (cleaned !== el.value) el.value = cleaned;
});