// JavaScript for HP Badminton website

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Booking form validation
    const bookingForm = document.getElementById('bookingForm');
    if (bookingForm) {
        bookingForm.addEventListener('submit', function(e) {
            const startTime = document.getElementById('start_time').value;
            const endTime = document.getElementById('end_time').value;
            const bookingDate = document.getElementById('booking_date').value;

            if (startTime >= endTime) {
                e.preventDefault();
                alert('Thời gian kết thúc phải sau thời gian bắt đầu!');
                return false;
            }

            const today = new Date().toISOString().split('T')[0];
            if (bookingDate < today) {
                e.preventDefault();
                alert('Không thể đặt sân cho ngày trong quá khứ!');
                return false;
            }
        });
    }

    // Real-time price calculation
    const startTimeInput = document.getElementById('start_time');
    const endTimeInput = document.getElementById('end_time');
    const courtSelect = document.getElementById('court_id');
    const priceDisplay = document.getElementById('total_price');

    if (startTimeInput && endTimeInput && courtSelect && priceDisplay) {
        function calculatePrice() {
            const startTime = startTimeInput.value;
            const endTime = endTimeInput.value;
            const courtId = courtSelect.value;

            if (startTime && endTime && courtId) {
                const start = new Date(`2000-01-01 ${startTime}`);
                const end = new Date(`2000-01-01 ${endTime}`);
                const hours = (end - start) / (1000 * 60 * 60);

                if (hours > 0) {
                    // Get court price from data attribute
                    const courtPrice = courtSelect.options[courtSelect.selectedIndex].getAttribute('data-price');
                    const totalPrice = hours * courtPrice;
                    priceDisplay.textContent = new Intl.NumberFormat('vi-VN').format(totalPrice) + ' VNĐ';
                }
            }
        }

        startTimeInput.addEventListener('change', calculatePrice);
        endTimeInput.addEventListener('change', calculatePrice);
        courtSelect.addEventListener('change', calculatePrice);
    }

    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });

    // Confirm delete actions
    const deleteButtons = document.querySelectorAll('.btn-delete');
    deleteButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            if (!confirm('Bạn có chắc chắn muốn xóa?')) {
                e.preventDefault();
            }
        });
    });

    // Search functionality
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const tableRows = document.querySelectorAll('tbody tr');
            
            tableRows.forEach(function(row) {
                const text = row.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }

    // Date picker restrictions
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(function(input) {
        const today = new Date().toISOString().split('T')[0];
        input.setAttribute('min', today);
    });

    // Time selection validation for dropdowns
    const startTimeSelect = document.getElementById('start_time');
    const endTimeSelect = document.getElementById('end_time');
    
    if (startTimeSelect && endTimeSelect) {
        startTimeSelect.addEventListener('change', function() {
            const startHour = parseInt(this.value.split(':')[0]);
            
            // Update end time options based on start time
            const endOptions = endTimeSelect.querySelectorAll('option');
            endOptions.forEach(function(option) {
                if (option.value !== '') {
                    const endHour = parseInt(option.value.split(':')[0]);
                    option.disabled = endHour <= startHour;
                }
            });
            
            // Reset end time if it's invalid
            if (endTimeSelect.value !== '') {
                const selectedEndHour = parseInt(endTimeSelect.value.split(':')[0]);
                if (selectedEndHour <= startHour) {
                    endTimeSelect.value = '';
                }
            }
        });
    }
});

// Utility functions
function formatCurrency(amount) {
    return new Intl.NumberFormat('vi-VN').format(amount) + ' VNĐ';
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('vi-VN');
}

function formatDateTime(dateTimeString) {
    const date = new Date(dateTimeString);
    return date.toLocaleString('vi-VN');
}

// AJAX functions for dynamic content
function loadCourtAvailability(courtId, date) {
    fetch(`api/court_availability.php?court_id=${courtId}&date=${date}`)
        .then(response => response.json())
        .then(data => {
            // Update availability display
            const availabilityDiv = document.getElementById('court-availability');
            if (availabilityDiv) {
                availabilityDiv.innerHTML = data.html;
            }
        })
        .catch(error => console.error('Error:', error));
}

function updateBookingStatus(bookingId, status) {
    fetch('api/update_booking_status.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            booking_id: bookingId,
            status: status
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Có lỗi xảy ra: ' + data.message);
        }
    })
    .catch(error => console.error('Error:', error));
}
