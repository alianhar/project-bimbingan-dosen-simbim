/**
 * Booking Calendar - SIMBIM
 * FullCalendar integration untuk sistem booking bimbingan
 */

class BookingCalendar {
    constructor(options = {}) {
        this.calendarEl = document.getElementById(options.elementId || 'bookingCalendar');
        this.calendar = null;
        this.selectedDate = null;
        this.selectedSlot = null;
        this.dosenId = options.dosenId || null;
        
        // Callbacks
        this.onDateSelect = options.onDateSelect || function() {};
        this.onSlotSelect = options.onSlotSelect || function() {};
        this.onEventClick = options.onEventClick || function() {};
        
        // URLs
        this.eventsUrl = options.eventsUrl || BASE_URL + 'mahasiswa/getCalendarEvents';
        this.slotsUrl = options.slotsUrl || BASE_URL + 'mahasiswa/getAvailableSlots';
        
        // Settings
        this.minDate = options.minDate || this.getTomorrow();
        this.maxDate = options.maxDate || this.getMaxDate(30);
        
        // Legend colors
        this.colors = {
            available: '#28a745',      // Green - jadwal tersedia
            blocked: '#dc3545',        // Red - libur/cuti
            booked: '#ffc107',         // Yellow - sudah ada booking
            myBooking: '#0d6efd',      // Blue - booking saya
            full: '#6c757d',           // Gray - kuota penuh
            past: '#e9ecef'            // Light gray - sudah lewat
        };

        if (this.calendarEl) {
            this.init();
        }
    }

    /**
     * Initialize FullCalendar
     */
    init() {
        const self = this;
        
        this.calendar = new FullCalendar.Calendar(this.calendarEl, {
            initialView: 'dayGridMonth',
            locale: 'id',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek'
            },
            buttonText: {
                today: 'Hari Ini',
                month: 'Bulan',
                week: 'Minggu'
            },
            firstDay: 1, // Monday
            selectable: true,
            selectMirror: true,
            dayMaxEvents: 3,
            validRange: {
                start: this.minDate,
                end: this.maxDate
            },
            
            // Event sources
            events: function(info, successCallback, failureCallback) {
                self.fetchEvents(info, successCallback, failureCallback);
            },
            
            // Date click handler
            dateClick: function(info) {
                self.handleDateClick(info);
            },
            
            // Event click handler
            eventClick: function(info) {
                self.handleEventClick(info);
            },
            
            // Day render - untuk styling
            dayCellDidMount: function(info) {
                self.styleDayCell(info);
            },
            
            // Loading indicator
            loading: function(isLoading) {
                if (isLoading) {
                    document.getElementById('calendarLoading')?.classList.remove('d-none');
                } else {
                    document.getElementById('calendarLoading')?.classList.add('d-none');
                }
            }
        });

        this.calendar.render();
    }

    /**
     * Fetch events from server
     */
    fetchEvents(info, successCallback, failureCallback) {
        if (!this.dosenId) {
            successCallback([]);
            return;
        }

        const params = new URLSearchParams({
            dosen_id: this.dosenId,
            start: info.startStr,
            end: info.endStr
        });

        fetch(`${this.eventsUrl}?${params}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const events = this.processEvents(data.events);
                    successCallback(events);
                } else {
                    Swal2.toastError(data.message || 'Gagal memuat jadwal');
                    successCallback([]);
                }
            })
            .catch(error => {
                console.error('Error fetching events:', error);
                Swal2.toastError('Gagal memuat jadwal');
                failureCallback(error);
            });
    }

    /**
     * Process events for calendar display
     */
    processEvents(events) {
        return events.map(event => {
            let backgroundColor, textColor, borderColor;
            
            switch(event.type) {
                case 'available':
                    backgroundColor = this.colors.available;
                    textColor = '#fff';
                    break;
                case 'blocked':
                    backgroundColor = this.colors.blocked;
                    textColor = '#fff';
                    break;
                case 'booked':
                    backgroundColor = this.colors.booked;
                    textColor = '#000';
                    break;
                case 'my-booking':
                    backgroundColor = this.colors.myBooking;
                    textColor = '#fff';
                    break;
                case 'full':
                    backgroundColor = this.colors.full;
                    textColor = '#fff';
                    break;
                default:
                    backgroundColor = this.colors.available;
                    textColor = '#fff';
            }

            return {
                id: event.id || null,
                title: event.title || '',
                start: event.start,
                end: event.end || null,
                allDay: event.allDay || false,
                backgroundColor: backgroundColor,
                borderColor: backgroundColor,
                textColor: textColor,
                extendedProps: {
                    type: event.type,
                    reason: event.reason || null,
                    quota: event.quota || null,
                    slots: event.slots || []
                }
            };
        });
    }

    /**
     * Handle date click
     */
    handleDateClick(info) {
        const clickedDate = info.dateStr;
        const today = new Date().toISOString().split('T')[0];
        const tomorrow = this.getTomorrow();
        
        // Check if date is valid
        if (clickedDate < tomorrow) {
            Swal2.warning('Booking harus dilakukan minimal 1 hari sebelum tanggal bimbingan.');
            return;
        }

        if (clickedDate > this.maxDate) {
            Swal2.warning('Booking maksimal 30 hari ke depan.');
            return;
        }

        // Check if date is blocked (from event)
        const events = this.calendar.getEvents();
        const blockedEvent = events.find(e => 
            e.startStr === clickedDate && 
            e.extendedProps.type === 'blocked'
        );

        if (blockedEvent) {
            Swal2.info(
                `Dosen tidak tersedia pada tanggal ini. ${blockedEvent.extendedProps.reason ? 'Alasan: ' + blockedEvent.extendedProps.reason : ''}`,
                'Tanggal Libur'
            );
            return;
        }

        this.selectedDate = clickedDate;
        this.highlightSelectedDate(info.dayEl);
        this.loadSlots(clickedDate);
        this.onDateSelect(clickedDate);
    }

    /**
     * Handle event click
     */
    handleEventClick(info) {
        const event = info.event;
        const props = event.extendedProps;
        
        const eventData = {
            title: event.title,
            date: this.formatDate(event.startStr),
            time: props.time || (event.allDay ? 'Seharian' : this.formatTime(event.startStr)),
            status: props.type,
            reason: props.reason,
            quota: props.quota
        };

        if (props.type === 'available' && !event.allDay) {
            // Show slot selection
            this.showSlotModal(event.startStr, props.slots);
        } else {
            Swal2.showEventDetails(eventData);
        }

        this.onEventClick(event);
    }

    /**
     * Load available slots for a date
     */
    loadSlots(date) {
        if (!this.dosenId) {
            Swal2.warning('Silakan pilih dosen pembimbing terlebih dahulu.');
            return;
        }

        const slotsContainer = document.getElementById('slotsContainer');
        const slotsLoading = document.getElementById('slotsLoading');
        const slotsList = document.getElementById('slotsList');
        const slotsEmpty = document.getElementById('slotsEmpty');
        const selectedDateDisplay = document.getElementById('selectedDateDisplay');

        if (slotsContainer) slotsContainer.style.display = 'block';
        if (slotsLoading) slotsLoading.style.display = 'block';
        if (slotsList) slotsList.innerHTML = '';
        if (slotsEmpty) slotsEmpty.style.display = 'none';
        if (selectedDateDisplay) selectedDateDisplay.textContent = this.formatDate(date);

        const params = new URLSearchParams({
            dosen_id: this.dosenId,
            date: date
        });

        fetch(`${this.slotsUrl}?${params}`)
            .then(response => response.json())
            .then(data => {
                if (slotsLoading) slotsLoading.style.display = 'none';

                if (!data.success) {
                    Swal2.toastError(data.message || 'Gagal memuat slot');
                    return;
                }

                if (data.slots.length === 0) {
                    if (slotsEmpty) slotsEmpty.style.display = 'block';
                    return;
                }

                this.renderSlots(data.slots);
            })
            .catch(error => {
                if (slotsLoading) slotsLoading.style.display = 'none';
                console.error('Error:', error);
                Swal2.toastError('Gagal memuat slot. Silakan coba lagi.');
            });
    }

    /**
     * Render slots
     */
    renderSlots(slots) {
        const slotsList = document.getElementById('slotsList');
        if (!slotsList) return;

        slotsList.innerHTML = '';
        const self = this;

        slots.forEach((slot, index) => {
            const slotDiv = document.createElement('div');
            slotDiv.className = 'col-md-3 col-6 mb-2';
            
            const isAvailable = slot.available_quota > 0;
            const cardClass = isAvailable ? 'slot-card available' : 'slot-card full';
            
            slotDiv.innerHTML = `
                <div class="${cardClass}" data-index="${index}" ${!isAvailable ? 'style="opacity:0.5;pointer-events:none;"' : ''}>
                    <div class="slot-time">${slot.start_time.substring(0,5)}</div>
                    <div class="slot-duration">${slot.duration} menit</div>
                    <div class="slot-quota ${isAvailable ? 'text-success' : 'text-danger'}">
                        ${isAvailable ? slot.available_quota + ' tersedia' : 'Penuh'}
                    </div>
                </div>
            `;

            if (isAvailable) {
                slotDiv.querySelector('.slot-card').addEventListener('click', function() {
                    // Remove previous selection
                    document.querySelectorAll('.slot-card').forEach(s => {
                        s.classList.remove('selected');
                    });
                    
                    // Select this slot
                    this.classList.add('selected');
                    
                    self.selectedSlot = slot;
                    document.getElementById('start_time').value = slot.start_time;
                    document.getElementById('end_time').value = slot.end_time;
                    document.getElementById('submitBtn').disabled = false;
                    
                    self.onSlotSelect(slot);
                });
            }

            slotsList.appendChild(slotDiv);
        });
    }

    /**
     * Highlight selected date
     */
    highlightSelectedDate(dayEl) {
        // Remove previous selection
        document.querySelectorAll('.fc-day.selected-date').forEach(el => {
            el.classList.remove('selected-date');
        });
        
        // Add selection to clicked date
        if (dayEl) {
            dayEl.classList.add('selected-date');
        }
    }

    /**
     * Style day cell based on events
     */
    styleDayCell(info) {
        const today = new Date().toISOString().split('T')[0];
        const dateStr = info.date.toISOString().split('T')[0];
        
        // Past dates
        if (dateStr <= today) {
            info.el.classList.add('fc-day-past');
        }
    }

    /**
     * Set dosen ID and reload calendar
     */
    setDosenId(dosenId) {
        this.dosenId = dosenId;
        if (this.calendar) {
            this.calendar.refetchEvents();
        }
        // Clear slots
        const slotsList = document.getElementById('slotsList');
        const slotsContainer = document.getElementById('slotsContainer');
        if (slotsList) slotsList.innerHTML = '';
        if (slotsContainer) slotsContainer.style.display = 'none';
        this.selectedDate = null;
        this.selectedSlot = null;
    }

    /**
     * Refresh calendar events
     */
    refresh() {
        if (this.calendar) {
            this.calendar.refetchEvents();
        }
    }

    /**
     * Helper: Get tomorrow's date
     */
    getTomorrow() {
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        return tomorrow.toISOString().split('T')[0];
    }

    /**
     * Helper: Get max date (days from now)
     */
    getMaxDate(days) {
        const maxDate = new Date();
        maxDate.setDate(maxDate.getDate() + days);
        return maxDate.toISOString().split('T')[0];
    }

    /**
     * Helper: Format date to Indonesian format
     */
    formatDate(dateStr) {
        const date = new Date(dateStr);
        const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                       'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        
        return `${days[date.getDay()]}, ${date.getDate()} ${months[date.getMonth()]} ${date.getFullYear()}`;
    }

    /**
     * Helper: Format time
     */
    formatTime(dateTimeStr) {
        const date = new Date(dateTimeStr);
        return date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    }
}

// Export to window
window.BookingCalendar = BookingCalendar;
