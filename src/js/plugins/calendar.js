import { Calendar } from "@fullcalendar/core";
import dayGridPlugin from "@fullcalendar/daygrid";
import timeGridPlugin from "@fullcalendar/timegrid";
import interactionPlugin from "@fullcalendar/interaction";
import bootstrap5Plugin from "@fullcalendar/bootstrap5";
import listPlugin from "@fullcalendar/list";
const Modal = window.bootstrap ? window.bootstrap.Modal : null;
import "bootstrap-icons/font/bootstrap-icons.css"; // Use Bootstrap Icons natively

document.addEventListener("DOMContentLoaded", function () {
  var calendarEl = document.getElementById("appointments-calendar");

  if (calendarEl) {
    const modalId = calendarEl.dataset.modalTarget || "bookAppointmentModal";
    const isReportCalendar = calendarEl.dataset.calendarReport === "true";
    let calendar;

    calendar = new Calendar(calendarEl, {
      plugins: [
        dayGridPlugin,
        timeGridPlugin,
        interactionPlugin,
        bootstrap5Plugin,
        listPlugin,
      ],
      themeSystem: "bootstrap5",
      initialView: "dayGridMonth",
      initialDate: calendarEl.dataset.initialDate || "2026-05-01",
      contentHeight: Number(calendarEl.dataset.contentHeight || 700),
      displayEventTime: true,
      lazyFetching: !isReportCalendar,
      customButtons: {
        addEvent: {
          click: function () {
            showCalendarModal(modalId);
          },
        },
      },
      headerToolbar: {
        left: isReportCalendar ? "prev,next today" : "prev,next today addEvent",
        center: "title",
        right: isReportCalendar ? "dayGridMonth,timeGridWeek,timeGridDay,listWeek" : "dayGridMonth,timeGridWeek,listWeek",
      },
      buttonIcons: {
        prev: "chevron-left",
        next: "chevron-right",
        today: "calendar-check",
      },
      events: getCalendarEvents(calendarEl, () => calendar),
      datesSet: function (info) {
        calendarEl.dataset.currentCalendarView = info.view.type;
        calendarEl.dataset.requestedCalendarView = info.view.type;
      },
      eventsSet: function (events) {
        if (!isReportCalendar) {
          const urlParams = new URLSearchParams(window.location.search);
          const autoEventId = urlParams.get("event_id");
          if (autoEventId) {
            const targetEvent = calendar.getEventById(autoEventId);
            if (targetEvent) {
              const editModalId = calendarEl.dataset.editModalTarget;
              if (editModalId) {
                // Clear the query param so it doesn't reopen
                urlParams.delete("event_id");
                const newSearch = urlParams.toString();
                const newUrl = window.location.pathname + (newSearch ? "?" + newSearch : "") + window.location.hash;
                window.history.replaceState({}, "", newUrl);

                if (editModalId === "appointmentDetailsModal") {
                  showAppointmentDetailsModal(editModalId, targetEvent);
                } else {
                  showEditEventModal(editModalId, targetEvent);
                }
              }
            }
          }
        }
      },
      dateClick: function (info) {
        if (isReportCalendar) {
          openReportCalendarDay(info.view.calendar, info.dateStr, calendarEl);
          return;
        }

        showCalendarModal(modalId, info.dateStr);
      },
      eventClick: function (info) {
        if (isReportCalendar) {
          const props = info.event.extendedProps || {};

          if (props.type === "appointment") {
            openReportAppointment(props);
            return;
          }

          if (props.type === "blood_drive_event") {
            const eventDate = props.date || normalizeCalendarDate(info.event.start);
            const eventId = String(info.event.id).replace("event-", "");
            window.location.href = `${window.location.origin}/admin/events?date=${eventDate}&event_id=${eventId}`;
            return;
          }

          openReportCalendarDay(info.view.calendar, props.date || normalizeCalendarDate(info.event.start), calendarEl);
          return;
        }

        const editModalId = calendarEl.dataset.editModalTarget;
        const props = info.event.extendedProps;
        if (editModalId && props && props.id && !props.bookingEventId) {
          if (editModalId === "appointmentDetailsModal") {
            showAppointmentDetailsModal(editModalId, info.event);
          } else {
            showEditEventModal(editModalId, info.event);
          }
        } else {
          showCalendarModal(
            modalId,
            info.event.start || undefined,
            props ? props.bookingEventId : undefined
          );
        }
      },
      eventDidMount: function (info) {
        const props = info.event.extendedProps || {};
        if (props.type === "appointment") {
          const escapeHtml = (str) => {
            if (!str) return '';
            return String(str)
              .replace(/&/g, '&amp;')
              .replace(/</g, '&lt;')
              .replace(/>/g, '&gt;')
              .replace(/"/g, '&quot;')
              .replace(/'/g, '&#039;');
          };

          const getTooltipStatusClass = (status) => {
            switch (status) {
              case 'booked':
              case 'checked_in':
              case 'completed':
                return 'bg-success text-white';
              case 'pending_review':
              case 'pending':
                return 'bg-warning text-dark';
              case 'cancelled':
              case 'rejected':
              case 'no_show':
                return 'bg-danger text-white';
              default:
                return 'bg-secondary text-white';
            }
          };

          const statusText = props.status ? props.status.replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase()) : "";
          const statusClass = getTooltipStatusClass(props.status);
          
          const donorName = escapeHtml(props.donor_name);
          const donorCode = escapeHtml(props.donor_code);
          const bloodType = escapeHtml(props.blood_type);
          const eventTitle = escapeHtml(props.event);
          const escapedStatusText = escapeHtml(statusText);

          const tooltipHtml = `
            <div class="text-start py-1" style="min-width: 200px; font-size: 0.8rem; line-height: 1.4;">
              <div class="fw-bold mb-2 border-bottom border-secondary pb-1 text-white" style="font-size: 0.85rem;">
                <i class="bi bi-person-fill me-1"></i>${donorName}
              </div>
              <div class="mb-1"><span class="text-white-50">Code:</span> <strong class="text-white">${donorCode}</strong></div>
              <div class="mb-1"><span class="text-white-50">Blood Type:</span> <span class="badge bg-danger text-white px-2 py-0.5">${bloodType}</span></div>
              <div class="mb-1"><span class="text-white-50">Status:</span> <span class="badge ${statusClass} px-2 py-0.5">${escapedStatusText}</span></div>
              <div class="lh-sm"><span class="text-white-50">Event/Drive:</span> <span class="text-white">${eventTitle}</span></div>
            </div>
          `;
          
          if (window.bootstrap && window.bootstrap.Tooltip) {
            new window.bootstrap.Tooltip(info.el, {
              title: tooltipHtml,
              html: true,
              placement: "top",
              trigger: "hover",
              container: "body",
            });
          }
        }

        if (props.type === "blood_drive_event" || props.event_date) {
          const escapeHtml = (str) => {
            if (!str) return '';
            return String(str)
              .replace(/&/g, '&amp;')
              .replace(/</g, '&lt;')
              .replace(/>/g, '&gt;')
              .replace(/"/g, '&quot;')
              .replace(/'/g, '&#039;');
          };

          const getTooltipStatusClass = (status) => {
            switch (status) {
              case 'approved':
              case 'upcoming':
              case 'ongoing':
              case 'completed':
                return 'bg-success text-white';
              case 'pending':
              case 'under_review':
                return 'bg-warning text-dark';
              case 'cancelled':
              case 'rejected':
                return 'bg-danger text-white';
              default:
                return 'bg-secondary text-white';
            }
          };

          const statusText = props.status ? props.status.replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase()) : "Active";
          const statusClass = getTooltipStatusClass(props.status);
          
          const eventTitle = escapeHtml(info.event.title || props.title);
          const eventCode = escapeHtml(props.event_code || "");
          const location = escapeHtml(props.location || "");
          const orgName = escapeHtml(props.organization_name || "None");
          const slots = escapeHtml(props.available_slots !== undefined ? props.available_slots : "N/A");
          const timeText = props.start_time ? escapeHtml(`${props.start_time} - ${props.end_time}`) : "";
          const escapedStatusText = escapeHtml(statusText);

          const tooltipHtml = `
            <div class="text-start py-1" style="min-width: 220px; font-size: 0.8rem; line-height: 1.4;">
              <div class="fw-bold mb-2 border-bottom border-secondary pb-1 text-white" style="font-size: 0.85rem;">
                <i class="bi bi-calendar-event-fill me-1"></i>${eventTitle}
              </div>
              ${eventCode ? `<div class="mb-1"><span class="text-white-50">Code:</span> <strong class="text-white">${eventCode}</strong></div>` : ''}
              <div class="mb-1"><span class="text-white-50">Org:</span> <span class="text-white">${orgName}</span></div>
              <div class="mb-1"><span class="text-white-50">Location:</span> <span class="text-white">${location}</span></div>
              ${timeText ? `<div class="mb-1"><span class="text-white-50">Time:</span> <span class="text-white">${timeText}</span></div>` : ''}
              <div class="mb-1"><span class="text-white-50">Slots:</span> <span class="badge bg-info text-dark px-2 py-0.5">${slots} available</span></div>
              <div class="mb-0"><span class="text-white-50">Status:</span> <span class="badge ${statusClass} px-2 py-0.5">${escapedStatusText}</span></div>
            </div>
          `;
          
          if (window.bootstrap && window.bootstrap.Tooltip) {
            new window.bootstrap.Tooltip(info.el, {
              title: tooltipHtml,
              html: true,
              placement: "top",
              trigger: "hover",
              container: "body",
            });
          }
        }
      },
      eventWillUnmount: function (info) {
        if (window.bootstrap && window.bootstrap.Tooltip) {
          const tooltip = window.bootstrap.Tooltip.getInstance(info.el);
          if (tooltip) {
            tooltip.dispose();
          }
        }
      },
    });
    calendar.render();
    enhanceCalendarButtons(calendarEl);
    bindReportCalendarViewButtons(calendarEl, isReportCalendar);

    // Custom styling is handled via CSS in _dashboard.scss to prevent state loss on re-renders
  }
});

function openReportCalendarDay(calendar, date, calendarEl) {
  const normalizedDate = normalizeCalendarDate(date);
  if (!normalizedDate || !calendar) return;

  if (calendarEl) {
    calendarEl.dataset.requestedCalendarView = "timeGridDay";
    calendarEl.dataset.currentCalendarView = "timeGridDay";
  }

  calendar.changeView("timeGridDay", normalizedDate);
  window.setTimeout(() => {
    calendar.refetchEvents();
  }, 50);
}

function openReportAppointment(props) {
  const search = props.appointment_code || props.donor_code || "";
  const isStaff = window.location.pathname.startsWith("/staff");
  const path = isStaff ? "/staff/appointment-reviews" : "/admin/appointment-reviews";
  const url = new URL(path, window.location.origin);

  if (search !== "") {
    url.searchParams.set("search", search);
  }
  url.hash = "managed-appointments";

  window.location.href = url.toString();
}

function showEditEventModal(modalId, calendarEvent) {
  const modalEl = document.getElementById(modalId);
  if (!modalEl) return;

  const props = calendarEvent.extendedProps;
  if (!props) return;

  // Set form actions
  const editForm = modalEl.querySelector("#editEventForm");
  if (editForm) {
    editForm.action = `${window.location.origin}/admin/events/${props.id}`;
  }
  const cancelForm = document.getElementById("cancelEventForm");
  if (cancelForm) {
    cancelForm.action = `${window.location.origin}/admin/events/${props.id}/cancel`;
  }

  // Populate fields
  const titleInput = modalEl.querySelector("#editEventTitle");
  if (titleInput) titleInput.value = props.title || "";

  const locationInput = modalEl.querySelector("#editEventLocation");
  if (locationInput) locationInput.value = props.location || "";

  const descriptionInput = modalEl.querySelector("#editEventDescription");
  if (descriptionInput) descriptionInput.value = props.description || "";

  const remarksInput = modalEl.querySelector("#editEventRemarks");
  if (remarksInput) remarksInput.value = props.remarks || "";

  const dateInput = modalEl.querySelector("#editEventDate");
  if (dateInput) {
    setFlatpickrValue(dateInput, props.event_date || "");
  }

  const startTimeInput = modalEl.querySelector("#editEventStartTime");
  if (startTimeInput) {
    setFlatpickrValue(startTimeInput, props.start_time || "");
  }

  const endTimeInput = modalEl.querySelector("#editEventEndTime");
  if (endTimeInput) {
    setFlatpickrValue(endTimeInput, props.end_time || "");
  }

  const expectedSlotsInput = modalEl.querySelector("#editEventExpectedSlots");
  if (expectedSlotsInput) expectedSlotsInput.value = props.expected_slots ?? "";

  const availableSlotsInput = modalEl.querySelector("#editEventAvailableSlots");
  if (availableSlotsInput) availableSlotsInput.value = props.available_slots ?? "";

  const statusSelect = modalEl.querySelector("#editEventStatus");
  if (statusSelect) {
    if (statusSelect.tomselect) {
      statusSelect.tomselect.setValue(props.status || "", true);
    } else {
      statusSelect.value = props.status || "";
    }
  }

  const orgSelect = modalEl.querySelector("#editEventOrg");
  if (orgSelect) {
    const organizationId = props.organization_id
      ? String(props.organization_id)
      : findSelectValueByText(orgSelect, props.organization_name || "");

    if (orgSelect.tomselect) {
      orgSelect.tomselect.setValue(organizationId, true);
    } else {
      orgSelect.value = organizationId;
      orgSelect.dispatchEvent(new Event("change", { bubbles: true }));
    }
  }

  const modal = Modal.getOrCreateInstance(modalEl);
  modal.show();
}

function findSelectValueByText(select, text) {
  const normalizedText = String(text || "").trim().toLowerCase();

  if (!normalizedText) return "";

  const option = Array.from(select.options || []).find((item) => {
    return item.textContent.trim().toLowerCase() === normalizedText;
  });

  return option ? option.value : "";
}

function setFlatpickrValue(input, value) {
  if (!input) return;
  if (input._flatpickr) {
    input._flatpickr.setDate(value, true);
  } else {
    input.value = value;
    input.dispatchEvent(new Event("input", { bubbles: true }));
    input.dispatchEvent(new Event("change", { bubbles: true }));
  }
}

function getCalendarEvents(calendarEl, getCalendar) {
  const eventsData = calendarEl.dataset.calendarEvents;
  if (!eventsData) return [];

  if (calendarEl.dataset.calendarReport === "true" && (eventsData.startsWith('/') || eventsData.startsWith('http://') || eventsData.startsWith('https://'))) {
    return function (info, successCallback, failureCallback) {
      const url = new URL(eventsData, window.location.origin);
      url.searchParams.set("start", info.startStr);
      url.searchParams.set("end", info.endStr);
      url.searchParams.set("view", resolveReportCalendarView(info, calendarEl, getCalendar));

      fetch(url.toString())
        .then((response) => {
          if (!response.ok) throw new Error("Calendar feed failed.");
          return response.json();
        })
        .then(successCallback)
        .catch(failureCallback);
    };
  }

  // If it is a URL, return it directly so FullCalendar fetches dynamically via AJAX
  if (eventsData.startsWith('/') || eventsData.startsWith('http://') || eventsData.startsWith('https://')) {
    return eventsData;
  }

  try {
    return JSON.parse(eventsData);
  } catch (error) {
    console.warn("Calendar events data could not be parsed.", error);
    return [];
  }
}

function resolveReportCalendarView(info, calendarEl, getCalendar) {
  const startDate = new Date(info.startStr);
  const endDate = new Date(info.endStr);
  const rangeDays = Number.isNaN(startDate.getTime()) || Number.isNaN(endDate.getTime())
    ? 0
    : Math.round((endDate.getTime() - startDate.getTime()) / 86400000);
  const requestedView = calendarEl.dataset.requestedCalendarView || info.view?.type || calendarEl.dataset.currentCalendarView || getCalendar()?.view?.type || "dayGridMonth";

  if (rangeDays > 8) {
    return "dayGridMonth";
  }

  if (rangeDays > 1 && requestedView !== "listWeek") {
    return "timeGridWeek";
  }

  if (rangeDays <= 1 && requestedView === "dayGridMonth") {
    return "timeGridDay";
  }

  return requestedView;
}

function bindReportCalendarViewButtons(calendarEl, isReportCalendar) {
  if (!isReportCalendar) return;

  calendarEl.addEventListener("click", function (event) {
    const button = event.target.closest("button");
    if (!button) return;

    if (button.classList.contains("fc-dayGridMonth-button")) {
      calendarEl.dataset.requestedCalendarView = "dayGridMonth";
      return;
    }

    if (button.classList.contains("fc-timeGridWeek-button")) {
      calendarEl.dataset.requestedCalendarView = "timeGridWeek";
      return;
    }

    if (button.classList.contains("fc-timeGridDay-button")) {
      calendarEl.dataset.requestedCalendarView = "timeGridDay";
      return;
    }

    if (button.classList.contains("fc-listWeek-button")) {
      calendarEl.dataset.requestedCalendarView = "listWeek";
    }
  });
}

function showCalendarModal(modalId, selectedDate, bookingEventId) {
  const modalEl = document.getElementById(modalId);

  if (!modalEl) return;

  if (selectedDate) {
    const dateInput =
      modalEl.querySelector('[data-calendar-date-field="true"]') ||
      modalEl.querySelector('input[name="event_date"]');

    if (dateInput) {
      setDateFieldValue(dateInput, selectedDate);
    }
  }

  if (bookingEventId) {
    selectBookingEvent(modalEl, bookingEventId);
  }

  const modal = Modal.getOrCreateInstance(modalEl);
  modal.show();
}

function selectBookingEvent(modalEl, bookingEventId) {
  const eventInput = modalEl.querySelector(
    `[data-event-option][value="${CSS.escape(String(bookingEventId))}"]`
  );

  if (!eventInput) return;

  eventInput.checked = true;
  eventInput.dispatchEvent(new Event("change", { bubbles: true }));
}

function setDateFieldValue(dateInput, selectedDate) {
  const normalizedDate = normalizeCalendarDate(selectedDate);

  if (dateInput._flatpickr) {
    dateInput._flatpickr.setDate(normalizedDate, true, "Y-m-d");
    return;
  }

  dateInput.value = normalizedDate;
  dateInput.dispatchEvent(new Event("input", { bubbles: true }));
  dateInput.dispatchEvent(new Event("change", { bubbles: true }));
}

function normalizeCalendarDate(value) {
  if (value instanceof Date) {
    const year = value.getFullYear();
    const month = String(value.getMonth() + 1).padStart(2, "0");
    const day = String(value.getDate()).padStart(2, "0");

    return `${year}-${month}-${day}`;
  }

  return String(value).slice(0, 10);
}

function enhanceCalendarButtons(calendarEl) {
  const addEventBtn = calendarEl.querySelector(".fc-addEvent-button");

  if (!addEventBtn || addEventBtn.dataset.enhanced === "true") return;

  const icon = document.createElement("i");
  icon.classList.add("bi", "bi-plus", "me-1");
  icon.setAttribute("aria-hidden", "true");

  const label = document.createElement("span");
  label.textContent = calendarEl.dataset.addEventLabel || "Book Appointment";

  addEventBtn.replaceChildren(icon, label);
  addEventBtn.dataset.enhanced = "true";
}

function showAppointmentDetailsModal(modalId, calendarEvent) {
  const modalEl = document.getElementById(modalId);
  if (!modalEl) return;

  const props = calendarEvent.extendedProps;
  if (!props) return;

  // Populate dynamic text labels in the read-only details modal
  const titleEl = modalEl.querySelector("#detailTitle");
  if (titleEl) titleEl.textContent = props.title || "Appointment Details";

  const dateEl = modalEl.querySelector("#detailDate");
  if (dateEl) {
    const dateObj = new Date(props.scheduled_at);
    dateEl.textContent = dateObj.toLocaleDateString('en-US', {
      weekday: 'long',
      year: 'numeric',
      month: 'long',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    });
  }

  const locationEl = modalEl.querySelector("#detailLocation");
  if (locationEl) locationEl.textContent = props.location || "Location pending";

  const statusEl = modalEl.querySelector("#detailStatus");
  if (statusEl) {
    const status = props.status || "pending";
    statusEl.textContent = status.replace('_', ' ').toUpperCase();
    statusEl.className = "status-badge " + getStatusBadgeClass(status);
  }

  const remarkContainer = modalEl.querySelector("#detailRemarkContainer");
  const remarkEl = modalEl.querySelector("#detailRemarks");
  if (props.document_remarks) {
    if (remarkEl) remarkEl.textContent = props.document_remarks;
    if (remarkContainer) remarkContainer.style.display = "block";
  } else {
    if (remarkContainer) remarkContainer.style.display = "none";
  }

  // Handle Cancel Form
  const cancelForm = modalEl.querySelector("#cancelAppointmentForm");
  if (cancelForm) {
    const status = props.status || "pending";
    if (status === "pending_review" || status === "booked") {
      const prefix = modalEl.dataset.cancelUrlPrefix || "/appointments";
      cancelForm.action = prefix + "/" + props.id + "/cancel";
      cancelForm.style.display = "block";
    } else {
      cancelForm.style.display = "none";
    }
  }

  const modal = Modal.getOrCreateInstance(modalEl);
  modal.show();
}

function getStatusBadgeClass(status) {
  switch (status) {
    case 'booked':
    case 'checked_in':
      return 'status-ok';
    case 'pending_review':
      return 'status-low';
    case 'cancelled':
    case 'rejected':
    case 'no_show':
      return 'status-critical';
    default:
      return 'status-low';
  }
}
