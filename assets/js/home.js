
    // Bắt đầu từ ngày hiện tại và đặt về 00:00:00
    const currentWeekStart = new Date()
    currentWeekStart.setHours(0, 0, 0, 0)
    

    
    // Đảm bảo tuần bắt đầu từ ngày hiện tại, không phải đầu tuần
    let currentCourt = '' // Will be set from PHP
    let currentBookings = [] // Biến mới để lưu trữ dữ liệu booking

    // Vietnamese day names array for dynamic day calculation
    const dayNames = ["CN", "T2", "T3", "T4", "T5", "T6", "T7"]

    function toggleCourtDropdown() {
      const dropdown = document.getElementById('courtDropdown')
      const arrow = document.getElementById('dropdownArrow')
      
      dropdown.classList.toggle('show')
      arrow.classList.toggle('rotated')
    }

         function selectCourt(courtId, courtName, status) {
       // Kiểm tra nếu sân đang bảo trì
       if (status === 'maintenance') {
         alert('⚠️ Sân ' + courtName + ' đang bảo trì!\n\nVui lòng chọn sân khác hoặc liên hệ với chúng tôi để biết thêm thông tin.');
         return;
       }
       
       currentCourt = courtId
       document.getElementById('selectedCourt').textContent = courtName
       
       // Update active state
       document.querySelectorAll('.court-option').forEach(option => {
         option.classList.remove('active')
       })
       event.target.classList.add('active')
       
       // Close dropdown
       document.getElementById('courtDropdown').classList.remove('show')
       document.getElementById('dropdownArrow').classList.remove('rotated')
       
       // Update schedule display for selected court
       updateScheduleForCourt(courtId)
     }

    // function updateScheduleForCourt(courtId) {
    //   // Load booking data for the selected court
    //   const startDate = currentWeekStart.toISOString().split('T')[0];
    //   const endDate = new Date(currentWeekStart);
    //   endDate.setDate(endDate.getDate() + 6);
    //   const endDateStr = endDate.toISOString().split('T')[0];
      
    //   fetch(`get_bookings.php?start_date=${startDate}&end_date=${endDateStr}&court_id=${courtId}`)
    //     .then(response => response.json())
    //     .then(data => {
    //       if (data.success) {
    //         currentBookings = data.bookings; // Lưu booking để sử dụng khi chuyển đổi khung giờ
    //         updateTimeSlots(currentBookings);
    //       } else {
    //         console.error('Error loading bookings:', data.error);
    //       }
    //     })
    //     .catch(error => {
    //       console.error('Error:', error);
    //     });
    // }

    function updateScheduleForCourt(courtId) {
      // Load booking data for the selected court
      const startDate = currentWeekStart.toISOString().split('T')[0];
      const endDate = new Date(currentWeekStart);
      endDate.setDate(endDate.getDate() + 6);
      const endDateStr = endDate.toISOString().split('T')[0];
      
      console.log('Loading bookings for court:', courtId, 'from', startDate, 'to', endDateStr);
      
      fetch(`get_bookings.php?start_date=${startDate}&end_date=${endDateStr}&court_id=${courtId}`)
        .then(response => {
          if (!response.ok) {
            throw new Error('Network response was not ok');
          }
          return response.json();
        })
        .then(data => {
          if (data.success) {
            currentBookings = data.bookings; // Lưu booking để sử dụng khi chuyển đổi khung giờ
            console.log('Loaded bookings:', currentBookings);
            updateTimeSlots(currentBookings);
          } else {
            console.error('Error loading bookings:', data.error);
            // Fallback to empty bookings if there's an error
            currentBookings = [];
            updateTimeSlots([]);
          }
        })
        .catch(error => {
          console.error('Error fetching bookings:', error);
          // Fallback to empty bookings if there's an error
          currentBookings = [];
          updateTimeSlots([]);
        });
    }

    function updateTimeSlots(bookings) {
  const now = new Date();
  
  // Xác định tất cả các slot thời gian, bất kể đang hiển thị hay không
  const allTimeSlots = document.querySelectorAll('.time-slot-cell');
  
  // Lấy khung thời gian hiện tại (sáng hoặc chiều)
  const isAfternoon = document.getElementById('afternoonSchedule').style.display !== 'none';
  const activeSlots = isAfternoon ? 
    document.querySelectorAll('#afternoonSchedule .time-slot-cell') : 
    document.querySelectorAll('#morningSchedule .time-slot-cell');
  
  const slotsPerDay = isAfternoon ? 8 : 9;
  
  // Xử lý các slot trong khung thời gian đang hiển thị
  activeSlots.forEach((slot, index) => {
    // Reset về trạng thái mặc định
    slot.style.removeProperty('opacity');
    slot.style.removeProperty('cursor');
    slot.style.removeProperty('pointer-events');
    slot.style.background = '#c3d9ff';
    slot.style.color = '#333';
    slot.classList.remove('booked', 'pending', 'past');
    
    // Tính toán ngày và giờ cho slot này
    const dayIndex = Math.floor(index / slotsPerDay);
    const timeIndex = index % slotsPerDay;
    
    // Tạo đối tượng Date cho slot hiện tại
    const slotDate = new Date(currentWeekStart);
    slotDate.setDate(currentWeekStart.getDate() + dayIndex);
    
    // Trích xuất giờ từ nội dung của slot
    const timeText = slot.textContent.trim().split('\n')[0];
    const hourMatch = timeText.match(/(\d+):00/);
    if (hourMatch) {
      const hours = parseInt(hourMatch[1], 10);
      slotDate.setHours(hours, 0, 0, 0);
      
      const priceSpan = slot.querySelector('.price');
      
      // Kiểm tra nếu slot này đã qua thời gian hiện tại
      if (slotDate < now) {
        // Đánh dấu là slot quá khứ
        slot.classList.add('past');
        slot.style.background = '#e9ecef';
        slot.style.color = '#6c757d';
        slot.style.opacity = '0.4';
        slot.style.cursor = 'not-allowed';
        slot.style.pointerEvents = 'none';
        
        if (priceSpan) {
          priceSpan.textContent = 'Quá hạn';
          priceSpan.style.color = '#6c757d';
        }
      } else {
        // Khôi phục style cho slot chưa qua
        if (priceSpan) {
          priceSpan.textContent = '80K';
          priceSpan.style.color = '#007bff';
        }
        
        // Xử lý các booking cho slot trong tương lai
        const booking = bookings && bookings.find(b => {
          const bookingDate = new Date(b.booking_date);
          const bookingHour = new Date(`2000-01-01 ${b.start_time}`).getHours();
          return bookingDate.getDate() === slotDate.getDate() && 
                bookingHour === hours;
        });
        
        if (booking) {
          // Slot đã được đặt - hiển thị màu khác và không cho click
          if (booking.status === 'confirmed') {
            slot.style.background = '#dc3545'; // Màu đỏ cho slot đã xác nhận
            slot.style.color = '#fff';
            slot.style.cursor = 'not-allowed';
            slot.style.pointerEvents = 'none';
            slot.classList.add('booked');
          } else {
            slot.style.background = '#ffc107'; // Màu vàng cho slot đang chờ
            slot.style.color = '#000';
            slot.style.cursor = 'not-allowed';
            slot.style.pointerEvents = 'none';
            slot.classList.add('pending');
          }
        } else {
          // Slot chưa được đặt - có thể click
          slot.style.cursor = 'pointer';
          slot.style.pointerEvents = 'auto';
        }
      }
    }
  });
  
  // Hide loading indicator after updating time slots
  hideLoadingIndicator();
}

    document.addEventListener('click', function(event) {
      const courtSelector = document.querySelector('.court-selector')
      if (!courtSelector.contains(event.target)) {
        document.getElementById('courtDropdown').classList.remove('show')
        document.getElementById('dropdownArrow').classList.remove('rotated')
      }
    })

    function formatDate(date) {
      const day = date.getDate()
      const month = date.getMonth() + 1
      return `${day}/${month}`
    }

         function updateWeekDisplay() {
       const weekEnd = new Date(currentWeekStart)
       weekEnd.setDate(currentWeekStart.getDate() + 6)

       // Update the date range display
       const dateRangeSpan = document.querySelector(".date-range-display")
       if (dateRangeSpan) {
         dateRangeSpan.textContent = `Từ ngày ${formatDate(currentWeekStart)} đến ngày ${formatDate(weekEnd)}`
       }

       // Get today's date for comparison
       const today = new Date()
       today.setHours(0, 0, 0, 0)

       // Update individual day labels
       const dayCells = document.querySelectorAll(".day-cell")
       dayCells.forEach((cell, index) => {
         const currentDate = new Date(currentWeekStart)
         currentDate.setDate(currentWeekStart.getDate() + index)

         const dayOfWeek = currentDate.getDay() // 0 = Sunday, 1 = Monday, ..., 6 = Saturday
         const dayName = dayNames[dayOfWeek]
         const dateStr = formatDate(currentDate)

         // Update the day name and date in the HTML
         const daySpan = cell.querySelector(`#day${index + 1}`)
         const dateSpan = cell.querySelector(`#date${index + 1}`)
         
         if (daySpan) daySpan.textContent = dayName
         if (dateSpan) dateSpan.textContent = dateStr

         // Highlight current day (today) instead of first day of week
         if (currentDate.getTime() === today.getTime()) {
           cell.style.background = "#007bff"
           cell.style.color = "#fff"
         } else {
           cell.style.background = "#f8f9fa"
           cell.style.border = "2px solid #ddd"
           cell.style.color = "#666"
         }
       })
     }

    function navigateWeek(direction) {
      // direction: -1 for previous week, 1 for next week
      
      // Prevent navigation to past weeks (since we now start from current day)
      if (direction === -1) {
        alert('Không thể xem tuần đã qua!')
        return
      }
      
      currentWeekStart.setDate(currentWeekStart.getDate() + direction * 7)
      updateWeekDisplay()
      
      // Reload booking data for the new week
      if (currentCourt) {
        // Show loading indicator
        showLoadingIndicator()
        
        // Reload booking data for the new week
        updateScheduleForCourt(currentCourt)
      } else {
        // Update time slots with empty booking data
        updateTimeSlots([])
      }
    }

    // Function to show loading indicator
    function showLoadingIndicator() {
      // Find the currently visible schedule (morning or afternoon)
      const morningSchedule = document.getElementById('morningSchedule')
      const afternoonSchedule = document.getElementById('afternoonSchedule')
      
      let targetSchedule = null
      if (morningSchedule && morningSchedule.style.display !== 'none') {
        targetSchedule = morningSchedule
      } else if (afternoonSchedule && afternoonSchedule.style.display !== 'none') {
        targetSchedule = afternoonSchedule
      }
      
      if (!targetSchedule) return
      
      // Add blur effect and disable pointer events to the schedule
      targetSchedule.style.filter = 'blur(2px)'
      targetSchedule.style.pointerEvents = 'none'
      targetSchedule.style.opacity = '0.6'
      
      // Create overlay element for the schedule
      const overlay = document.createElement('div')
      overlay.id = 'scheduleLoadingOverlay'
      overlay.style.cssText = `
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255, 255, 255, 0.8);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        z-index: 1000;
        border-radius: 8px;
        pointer-events: none;
      `
      
      // Create loading content with "loading 3 dots" animation
      const loadingContent = document.createElement('div')
      loadingContent.style.cssText = `
        text-align: center;
        color: #007bff;
        background: white;
        padding: 20px 30px;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        pointer-events: none;
      `
      
      // Create animated dots
      const dots = document.createElement('div')
      dots.style.cssText = `
        font-size: 24px;
        font-weight: bold;
        color: #007bff;
        margin-bottom: 10px;
      `
      dots.innerHTML = 'Loading<span class="dot1">.</span><span class="dot2">.</span><span class="dot3">.</span>'
      
      // Add CSS for dot animation
      const style = document.createElement('style')
      style.textContent = `
        @keyframes dotAnimation {
          0%, 20% { opacity: 0; }
          50% { opacity: 1; }
          100% { opacity: 0; }
        }
        .dot1 { animation: dotAnimation 1.4s infinite; }
        .dot2 { animation: dotAnimation 1.4s infinite 0.2s; }
        .dot3 { animation: dotAnimation 1.4s infinite 0.4s; }
      `
      document.head.appendChild(style)
      
      loadingContent.appendChild(dots)
      loadingContent.innerHTML += '<div style="font-size: 14px; color: #6c757d; margin-top: 5px;">Đang tải lịch đặt sân...</div>'
      
      overlay.appendChild(loadingContent)
      
      // Set target schedule to relative position if not already
      if (getComputedStyle(targetSchedule).position === 'static') {
        targetSchedule.style.position = 'relative'
      }
      
      // Add overlay to target schedule
      targetSchedule.appendChild(overlay)
    }

    // Function to hide loading indicator
    function hideLoadingIndicator() {
      const overlay = document.getElementById('scheduleLoadingOverlay')
      if (overlay) {
        overlay.remove()
      }
      
      // Restore normal state of both schedules
      const morningSchedule = document.getElementById('morningSchedule')
      const afternoonSchedule = document.getElementById('afternoonSchedule')
      
      if (morningSchedule) {
        morningSchedule.style.filter = ''
        morningSchedule.style.pointerEvents = ''
        morningSchedule.style.opacity = ''
      }
      
      if (afternoonSchedule) {
        afternoonSchedule.style.filter = ''
        afternoonSchedule.style.pointerEvents = ''
        afternoonSchedule.style.opacity = ''
      }
    }

    function showMorningFrame() {
  document.getElementById("morningSchedule").style.display = "block";
  document.getElementById("afternoonSchedule").style.display = "none";
  document.getElementById("morningBtn").classList.add("active");
  document.getElementById("morningBtn").classList.remove("inactive");
  document.getElementById("afternoonBtn").classList.remove("active");
  document.getElementById("afternoonBtn").classList.add("inactive");
  updateTimeSlots(currentBookings); // Sử dụng dữ liệu booking đã lưu
}

function showAfternoonFrame() {
  document.getElementById("morningSchedule").style.display = "none";
  document.getElementById("afternoonSchedule").style.display = "block";
  document.getElementById("afternoonBtn").classList.add("active");
  document.getElementById("afternoonBtn").classList.remove("inactive");
  document.getElementById("morningBtn").classList.remove("active");
  document.getElementById("morningBtn").classList.add("inactive");
  updateTimeSlots(currentBookings); // Sử dụng dữ liệu booking đã lưu
}

    document.addEventListener("DOMContentLoaded", () => {
  const containers = document.querySelectorAll(".time-slots-container");
  containers.forEach((container) => {
    container.style.scrollBehavior = "smooth";
  });

  // Kiểm tra thời gian hiện tại để chọn khung giờ phù hợp
  const currentHour = new Date().getHours();
  
  if (currentHour >= 14 && currentHour <= 22) {
    // Nếu thời gian hiện tại từ 14h-22h thì hiển thị khung chiều
    showAfternoonFrame();
  } else {
    // Các thời gian còn lại hiển thị khung sáng
    showMorningFrame();
  }

  updateWeekDisplay();
  
      // Load initial booking data
    if (currentCourt) {
      console.log('Initial load for court:', currentCourt);
      updateScheduleForCourt(currentCourt);
    } else {
      console.log('No court selected, showing empty slots');
      updateTimeSlots([]);
    }

    // Function to open login popup for logged-out users
    function openLoginPopup(selectedDate, startTime, endTime) {
      console.log('Opening login popup with:', selectedDate, startTime, endTime);
      // Create popup modal
      const popup = document.createElement('div');
      popup.className = 'booking-popup-overlay';
      popup.innerHTML = `
        <div class="booking-popup">
          <div class="popup-header">
            <h3>Đăng nhập để đặt sân</h3>
            <button class="close-popup" onclick="closeLoginPopup()">
              <i class="fas fa-times"></i>
            </button>
          </div>
          <div class="popup-content">
            <div class="selected-time-info">
              <i class="fas fa-calendar-alt"></i>
              <strong>Thời gian đã chọn:</strong> ${selectedDate} từ ${startTime} đến ${endTime}
            </div>
            <div style="text-align: center; margin: 20px 0;">
              <i class="fas fa-user-lock" style="font-size: 3rem; color: #4ecdc4; margin-bottom: 15px;"></i>
              <p style="color: #666; margin-bottom: 20px;">Vui lòng đăng nhập để tiếp tục đặt sân</p>
            </div>
            <form id="popupLoginForm" method="POST" action="login.php">
              <input type="hidden" name="redirect_booking" value="1">
              <input type="hidden" name="selected_date" value="${selectedDate}">
              <input type="hidden" name="selected_start_time" value="${startTime}">
              <input type="hidden" name="selected_end_time" value="${endTime}">
              
              <div>
                <input type="text" name="username" placeholder="Tên đăng nhập" required>
              </div>
              
              <div>
                <input type="password" name="password" placeholder="Mật khẩu" required>
              </div>
              
              <div class="popup-buttons">
                <button type="button" class="cancel-btn" onclick="closeLoginPopup()">
                  <i class="fas fa-times"></i> Hủy
                </button>
                <button type="submit" class="submit-btn">
                  <i class="fas fa-sign-in-alt"></i> Đăng nhập
                </button>
              </div>
            </form>
            
            <div style="text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
              <p style="color: #666; margin-bottom: 10px;">Chưa có tài khoản?</p>
              <a href="register.php" class="btn btn-secondary" style="text-decoration: none;">
                <i class="fas fa-user-plus"></i> Đăng ký ngay
              </a>
            </div>
          </div>
        </div>
      `;
      
      document.body.appendChild(popup);
      
      // Add fade-in animation
      setTimeout(() => {
        popup.style.opacity = '1';
        popup.querySelector('.booking-popup').style.transform = 'translateY(0)';
      }, 10);
    }

    // Function to close login popup
    function closeLoginPopup() {
      const popup = document.querySelector('.booking-popup-overlay');
      if (popup) {
        popup.style.opacity = '0';
        popup.querySelector('.booking-popup').style.transform = 'translateY(-50px)';
        setTimeout(() => {
          popup.remove();
        }, 300);
      }
    }

    // Function to handle time slot clicks and open booking popup
    function handleTimeSlotClick(event) {
      console.log('Time slot clicked!'); // Debug log
      const timeSlot = event.currentTarget;
      
      // Check if slot is disabled
      if (timeSlot.classList.contains('past') || 
          timeSlot.classList.contains('booked') || 
          timeSlot.classList.contains('pending')) {
        console.log('Slot is past/booked/pending, ignoring click');
        return;
      }
      
      // Extract time information from the slot
      const timeText = timeSlot.textContent.trim().split('\n')[0];
      const timeMatch = timeText.match(/(\d+):00 - (\d+):00/);
      
      if (!timeMatch) {
        console.log('No time match found in slot text:', timeText);
        return;
      }
      
      const startHour = timeMatch[1];
      const endHour = timeMatch[2];
      console.log('Extracted time:', startHour, 'to', endHour);
      
      // Find the day index for this slot
      const allSlots = Array.from(document.querySelectorAll('.time-slot-cell'));
      const slotIndex = allSlots.indexOf(timeSlot);
      
      // Calculate which day this slot belongs to
      const isAfternoon = document.getElementById('afternoonSchedule').style.display !== 'none';
      const slotsPerDay = isAfternoon ? 8 : 9;
      const dayIndex = Math.floor(slotIndex / slotsPerDay);
      
      // Calculate the date for this slot
      const slotDate = new Date(currentWeekStart);
      slotDate.setDate(currentWeekStart.getDate() + dayIndex);
      const dateString = slotDate.toISOString().split('T')[0];
      
      // Check if user is logged in (will be set from PHP)
      if (!window.userLoggedIn) {
        console.log('User not logged in, showing login popup');
        // Show login popup for logged-out users
        openLoginPopup(dateString, startHour + ':00', endHour + ':00');
      } else {
        console.log('User logged in, showing booking popup');
        // Open booking popup with pre-filled data for logged-in users
        openBookingPopup(dateString, startHour + ':00', endHour + ':00');
      }
    }

    // Add click event listeners to time slot cells
    function addTimeSlotClickListeners() {
      const timeSlots = document.querySelectorAll('.time-slot-cell');
      console.log('Found', timeSlots.length, 'time slots to add listeners to');
      timeSlots.forEach((slot, index) => {
        // Remove existing listeners to prevent duplicates
        slot.removeEventListener('click', handleTimeSlotClick);
        // Add new listener
        slot.addEventListener('click', handleTimeSlotClick);
        console.log('Added click listener to slot', index);
      });
    }

    // Initial setup
    addTimeSlotClickListeners();

    // Re-add listeners when schedule updates
    const originalUpdateTimeSlots = updateTimeSlots;
    updateTimeSlots = function(bookings) {
      originalUpdateTimeSlots(bookings);
      // Add a small delay to ensure DOM is updated
      setTimeout(addTimeSlotClickListeners, 100);
      
      // Log the update for debugging
      console.log('Time slots updated with bookings:', bookings);
    };

    // Also add listeners when DOM is fully loaded
    document.addEventListener('DOMContentLoaded', function() {
      console.log('DOM loaded, adding time slot listeners');
      setTimeout(addTimeSlotClickListeners, 200);
      

    });
  });

  // User dropdown functionality
  function toggleUserDropdown() {
    const dropdown = document.getElementById('userDropdown');
    const arrow = document.querySelector('.user-avatar .dropdown-arrow');
    
    dropdown.classList.toggle('show');
    arrow.classList.toggle('rotated');
  }

     // Close dropdown when clicking outside
   document.addEventListener('click', function(event) {
     const userAvatar = document.querySelector('.user-avatar');
     const dropdown = document.getElementById('userDropdown');
     
     if (userAvatar && !userAvatar.contains(event.target) && dropdown) {
       dropdown.classList.remove('show');
       const arrow = document.querySelector('.user-avatar .dropdown-arrow');
       if (arrow) arrow.classList.remove('rotated');
     }
   });

   // Booking form functionality (will be enabled from PHP if user is logged in)
   if (window.userLoggedIn) {
   document.addEventListener('DOMContentLoaded', function() {
     const startTimeSelect = document.getElementById('startTime');
     const endTimeSelect = document.getElementById('endTime');
     const courtSelect = document.getElementById('courtSelect');
     const pricePreview = document.getElementById('pricePreview');
     const totalPriceSpan = document.getElementById('totalPrice');
     const submitBtn = document.getElementById('submitBtn');
     const bookingForm = document.getElementById('bookingForm');

     // Function to update time slot availability in main form
     function updateFormTimeSlotAvailability() {
       const selectedDate = document.getElementById('bookingDate').value;
       const selectedCourt = courtSelect.value;
       
       if (!selectedDate || !selectedCourt) return;
       
       // Get current bookings for the selected date and court
       fetch(`get_bookings.php?start_date=${selectedDate}&end_date=${selectedDate}&court_id=${selectedCourt}`)
         .then(response => response.json())
         .then(data => {
           if (data.success) {
             const bookings = data.bookings;
             
             // Update start time options
             updateTimeSelectOptions(startTimeSelect, bookings, 'start');
             // Update end time options
             updateTimeSelectOptions(endTimeSelect, bookings, 'end');
           }
         })
         .catch(error => {
           console.error('Error fetching bookings for main form:', error);
         });
     }

     // Function to update time select options based on availability
     function updateTimeSelectOptions(timeSelect, bookings, type) {
       const currentValue = timeSelect.value;
       const options = timeSelect.querySelectorAll('option');
       
       options.forEach(option => {
         if (option.value === '') return; // Skip placeholder option
         
         const time = option.value;
         const isBooked = isTimeSlotBooked(time, bookings, type);
         
         if (isBooked) {
           option.disabled = true;
           option.setAttribute('data-booked', 'true');
           option.style.color = '#999';
           option.style.backgroundColor = '#f8f9fa';
           option.textContent = option.textContent + ' (Đã đặt)';
         } else {
           option.disabled = false;
           option.removeAttribute('data-booked');
           option.style.color = '';
           option.style.backgroundColor = '';
           option.textContent = option.textContent.replace(' (Đã đặt)', '');
         }
       });
       
       // If current value is now disabled, clear it
       if (timeSelect.value && timeSelect.querySelector(`option[value="${timeSelect.value}"]`).disabled) {
         timeSelect.value = '';
         calculatePrice();
         validateForm();
       }
     }

     // Function to check if a time slot is booked
     function isTimeSlotBooked(time, bookings, type) {
       return bookings.some(booking => {
         if (type === 'start') {
           // For start time, check if the slot conflicts with existing bookings
           const startHour = parseInt(time.split(':')[0]);
           const endHour = parseInt(time.split(':')[0]) + 1;
           
           return booking.start_time <= time && booking.end_time > time;
         } else {
           // For end time, check if the slot conflicts with existing bookings
           const startHour = parseInt(time.split(':')[0]);
           
           return booking.start_time < time && booking.end_time >= time;
         }
       });
     }

     // Calculate total price based on time duration
     function calculatePrice() {
       const startTime = startTimeSelect.value;
       const endTime = endTimeSelect.value;
       const selectedOption = courtSelect.options[courtSelect.selectedIndex];
       const pricePerHour = parseFloat(selectedOption.dataset.price) || 0;
       
       if (startTime && endTime && pricePerHour > 0) {
         const start = new Date(`2000-01-01 ${startTime}`);
         const end = new Date(`2000-01-01 ${endTime}`);
         
         if (end <= start) {
           totalPriceSpan.textContent = 'Thời gian không hợp lệ';
           pricePreview.style.display = 'block';
           return 0;
         }
         
         const durationHours = (end - start) / (1000 * 60 * 60);
         const totalPrice = durationHours * pricePerHour;
         
         totalPriceSpan.textContent = totalPrice.toLocaleString('vi-VN') + 'đ';
         pricePreview.style.display = 'block';
         
         return totalPrice;
       } else {
         pricePreview.style.display = 'none';
         return 0;
       }
     }

     // Check if form is valid
     function validateForm() {
       const date = document.getElementById('bookingDate').value;
       const startTime = startTimeSelect.value;
       const endTime = endTimeSelect.value;
       const court = courtSelect.value;
       
       const isValid = date && startTime && endTime && court;
       submitBtn.disabled = !isValid;
       
       return isValid;
     }

     // Event listeners
     startTimeSelect.addEventListener('change', function() {
       calculatePrice();
       validateForm();
     });

     endTimeSelect.addEventListener('change', function() {
       // Kiểm tra thời gian hợp lệ
       const startTime = startTimeSelect.value;
       const endTime = endTimeSelect.value;
       
       if (startTime && endTime) {
         const start = new Date(`2000-01-01 ${startTime}`);
         const end = new Date(`2000-01-01 ${endTime}`);
         
         if (end <= start) {
           alert('Giờ kết thúc phải sau giờ bắt đầu!');
           endTimeSelect.value = '';
           return;
         }
       }
       
       calculatePrice();
       validateForm();
     });

     courtSelect.addEventListener('change', function() {
       updateFormTimeSlotAvailability();
       calculatePrice();
       validateForm();
     });

     document.getElementById('bookingDate').addEventListener('change', function() {
       updateFormTimeSlotAvailability();
       validateForm();
     });

     // Form submission
     bookingForm.addEventListener('submit', function(e) {
       e.preventDefault();
       
       if (!validateForm()) {
         alert('Vui lòng điền đầy đủ thông tin bắt buộc!');
         return;
       }

       // Show loading state
       submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang xử lý...';
       submitBtn.disabled = true;

       // Submit form
       this.submit();
     });

     // Set minimum date to today
     const today = new Date().toISOString().split('T')[0];
     document.getElementById('bookingDate').min = today;
     
     // Check availability when form loads
     setTimeout(() => {
       if (document.getElementById('bookingDate').value && courtSelect.value) {
         updateFormTimeSlotAvailability();
       }
     }, 500);
   });

   // Check for pending booking after login and open popup
   if (window.pendingBooking) {
     document.addEventListener('DOMContentLoaded', function() {
       // Wait a bit for the page to fully load
       setTimeout(() => {
         openBookingPopup(window.pendingBooking.date, window.pendingBooking.start_time, window.pendingBooking.end_time);
       }, 500);
     });
   }

       // Function to open time slot selector
    function openTimeSlotSelector() {
      // Scroll to calendar section
      document.querySelector('.booking-calendar').scrollIntoView({
        behavior: 'smooth'
      });
    }

    // Function to open booking popup
    function openBookingPopup(selectedDate, startTime, endTime) {
      // Create popup modal
      const popup = document.createElement('div');
      popup.className = 'booking-popup-overlay';
      popup.innerHTML = `
        <div class="booking-popup">
          <div class="popup-header">
            <h3>Đặt sân cầu lông</h3>
            <button class="close-popup" onclick="closeBookingPopup()">
              <i class="fas fa-times"></i>
            </button>
          </div>
          <div class="popup-content">
            <div class="selected-time-info">
              <i class="fas fa-calendar-alt"></i>
              <strong>Thời gian đã chọn:</strong> ${selectedDate} từ ${startTime} đến ${endTime}
            </div>
            <form id="popupBookingForm" method="POST" action="process_booking.php">
              <div>
                <input type="text" name="customer_name" placeholder="Họ và tên" 
                       value="${window.currentUser ? window.currentUser.username : ''}" readonly>
                <small style="color: #666; font-size: 0.8rem;">
                  <i class="fas fa-info-circle"></i> Thông tin từ tài khoản của bạn
                </small>
              </div>
              
              <div>
                <input type="tel" name="customer_phone" placeholder="Số điện thoại" 
                       value="${window.currentUser ? window.currentUser.phone : ''}" readonly>
              </div>
              
              <div>
                <input type="date" name="booking_date" value="${selectedDate}" readonly>
                <small style="color: #666; font-size: 0.8rem;">
                  <i class="fas fa-info-circle"></i> Ngày đã chọn từ lịch
                </small>
              </div>
              
              <div class="time-input-group">
                <div class="time-input">
                  <label for="popupStartTime">Giờ bắt đầu:</label>
                  <select name="start_time" id="popupStartTime" required>
                    <option value="">Chọn giờ bắt đầu</option>
                    <option value="05:00" ${startTime === '05:00' ? 'selected' : ''}>05:00</option>
                    <option value="06:00" ${startTime === '06:00' ? 'selected' : ''}>06:00</option>
                    <option value="07:00" ${startTime === '07:00' ? 'selected' : ''}>07:00</option>
                    <option value="08:00" ${startTime === '08:00' ? 'selected' : ''}>08:00</option>
                    <option value="09:00" ${startTime === '09:00' ? 'selected' : ''}>09:00</option>
                    <option value="10:00" ${startTime === '10:00' ? 'selected' : ''}>10:00</option>
                    <option value="11:00" ${startTime === '11:00' ? 'selected' : ''}>11:00</option>
                    <option value="12:00" ${startTime === '12:00' ? 'selected' : ''}>12:00</option>
                    <option value="13:00" ${startTime === '13:00' ? 'selected' : ''}>13:00</option>
                    <option value="14:00" ${startTime === '14:00' ? 'selected' : ''}>14:00</option>
                    <option value="15:00" ${startTime === '15:00' ? 'selected' : ''}>15:00</option>
                    <option value="16:00" ${startTime === '16:00' ? 'selected' : ''}>16:00</option>
                    <option value="17:00" ${startTime === '17:00' ? 'selected' : ''}>17:00</option>
                    <option value="18:00" ${startTime === '18:00' ? 'selected' : ''}>18:00</option>
                    <option value="19:00" ${startTime === '19:00' ? 'selected' : ''}>19:00</option>
                    <option value="20:00" ${startTime === '20:00' ? 'selected' : ''}>20:00</option>
                    <option value="21:00" ${startTime === '21:00' ? 'selected' : ''}>21:00</option>
                  </select>
                </div>
                
                <div class="time-input">
                  <label for="popupEndTime">Giờ kết thúc:</label>
                  <select name="end_time" id="popupEndTime" required>
                    <option value="">Chọn giờ kết thúc</option>
                    <option value="06:00" ${endTime === '06:00' ? 'selected' : ''}>06:00</option>
                    <option value="07:00" ${endTime === '07:00' ? 'selected' : ''}>07:00</option>
                    <option value="08:00" ${endTime === '08:00' ? 'selected' : ''}>08:00</option>
                    <option value="09:00" ${endTime === '09:00' ? 'selected' : ''}>09:00</option>
                    <option value="10:00" ${endTime === '10:00' ? 'selected' : ''}>10:00</option>
                    <option value="11:00" ${endTime === '11:00' ? 'selected' : ''}>11:00</option>
                    <option value="12:00" ${endTime === '12:00' ? 'selected' : ''}>12:00</option>
                    <option value="13:00" ${endTime === '13:00' ? 'selected' : ''}>13:00</option>
                    <option value="14:00" ${endTime === '14:00' ? 'selected' : ''}>14:00</option>
                    <option value="15:00" ${endTime === '15:00' ? 'selected' : ''}>15:00</option>
                    <option value="16:00" ${endTime === '16:00' ? 'selected' : ''}>16:00</option>
                    <option value="17:00" ${endTime === '17:00' ? 'selected' : ''}>17:00</option>
                    <option value="18:00" ${endTime === '18:00' ? 'selected' : ''}>18:00</option>
                    <option value="19:00" ${endTime === '19:00' ? 'selected' : ''}>19:00</option>
                    <option value="20:00" ${endTime === '20:00' ? 'selected' : ''}>20:00</option>
                    <option value="21:00" ${endTime === '21:00' ? 'selected' : ''}>21:00</option>
                    <option value="22:00" ${endTime === '22:00' ? 'selected' : ''}>22:00</option>
                  </select>
                </div>
              </div>
              
              <div>
                <select name="court_id" id="popupCourtSelect" required>
                  <option value="">Chọn sân</option>
                  <!-- Courts will be populated from PHP -->
                </select>
              </div>
              
              <div>
                <textarea name="notes" placeholder="Ghi chú (tùy chọn)" rows="4"></textarea>
              </div>
              
              <div class="price-preview" id="popupPricePreview" style="display: none;">
                <strong>Tổng tiền: <span id="popupTotalPrice">0đ</span></strong>
              </div>
              
              <div class="popup-buttons">
                <button type="button" class="cancel-btn" onclick="closeBookingPopup()">
                  <i class="fas fa-times"></i> Hủy
                </button>
                <button type="submit" class="submit-btn" id="popupSubmitBtn" disabled>
                  <i class="fas fa-check"></i> Đặt sân
                </button>
              </div>
            </form>
          </div>
        </div>
      `;
      
      document.body.appendChild(popup);
      
      // Add event listeners for popup form
      setupPopupFormHandlers();
    }

    // Function to close booking popup
    function closeBookingPopup() {
      const popup = document.querySelector('.booking-popup-overlay');
      if (popup) {
        popup.remove();
      }
    }

    // Function to setup popup form handlers
    function setupPopupFormHandlers() {
      const startTimeSelect = document.getElementById('popupStartTime');
      const endTimeSelect = document.getElementById('popupEndTime');
      const courtSelect = document.getElementById('popupCourtSelect');
      const pricePreview = document.getElementById('popupPricePreview');
      const totalPriceSpan = document.getElementById('popupTotalPrice');
      const submitBtn = document.getElementById('popupSubmitBtn');
      const bookingForm = document.getElementById('popupBookingForm');

      // Function to update time slot availability in form
      function updateFormTimeSlotAvailability() {
        const selectedDate = document.querySelector('input[name="booking_date"]').value;
        const selectedCourt = courtSelect.value;
        
        if (!selectedDate || !selectedCourt) return;
        
        // Get current bookings for the selected date and court
        fetch(`get_bookings.php?start_date=${selectedDate}&end_date=${selectedDate}&court_id=${selectedCourt}`)
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              const bookings = data.bookings;
              
              // Update start time options
              updateTimeSelectOptions(startTimeSelect, bookings, 'start');
              // Update end time options
              updateTimeSelectOptions(endTimeSelect, bookings, 'end');
            }
          })
          .catch(error => {
            console.error('Error fetching bookings for form:', error);
          });
      }

      // Function to update time select options based on availability
      function updateTimeSelectOptions(timeSelect, bookings, type) {
        const currentValue = timeSelect.value;
        const options = timeSelect.querySelectorAll('option');
        
        options.forEach(option => {
          if (option.value === '') return; // Skip placeholder option
          
          const time = option.value;
          const isBooked = isTimeSlotBooked(time, bookings, type);
          
                     if (isBooked) {
             option.disabled = true;
             option.setAttribute('data-booked', 'true');
             option.style.color = '#999';
             option.style.backgroundColor = '#f8f9fa';
             option.textContent = option.textContent + ' (Đã đặt)';
           } else {
             option.disabled = false;
             option.removeAttribute('data-booked');
             option.style.color = '';
             option.style.backgroundColor = '';
             option.textContent = option.textContent.replace(' (Đã đặt)', '');
           }
        });
        
        // If current value is now disabled, clear it
        if (timeSelect.value && timeSelect.querySelector(`option[value="${timeSelect.value}"]`).disabled) {
          timeSelect.value = '';
          calculatePopupPrice();
          validatePopupForm();
        }
      }

      // Function to check if a time slot is booked
      function isTimeSlotBooked(time, bookings, type) {
        return bookings.some(booking => {
          if (type === 'start') {
            // For start time, check if the slot conflicts with existing bookings
            const startHour = parseInt(time.split(':')[0]);
            const endHour = parseInt(time.split(':')[0]) + 1;
            
            return booking.start_time <= time && booking.end_time > time;
          } else {
            // For end time, check if the slot conflicts with existing bookings
            const startHour = parseInt(time.split(':')[0]);
            
            return booking.start_time < time && booking.end_time >= time;
          }
        });
      }

      // Calculate total price based on time duration
      function calculatePopupPrice() {
        const startTime = startTimeSelect.value;
        const endTime = endTimeSelect.value;
        const selectedOption = courtSelect.options[courtSelect.selectedIndex];
        const pricePerHour = parseFloat(selectedOption.dataset.price) || 0;
        
        if (startTime && endTime && pricePerHour > 0) {
          const start = new Date(`2000-01-01 ${startTime}`);
          const end = new Date(`2000-01-01 ${endTime}`);
          
          if (end <= start) {
            totalPriceSpan.textContent = 'Thời gian không hợp lệ';
            pricePreview.style.display = 'block';
            return 0;
          }
          
          const durationHours = (end - start) / (1000 * 60 * 60);
          const totalPrice = durationHours * pricePerHour;
          
          totalPriceSpan.textContent = totalPrice.toLocaleString('vi-VN') + 'đ';
          pricePreview.style.display = 'block';
          
          return totalPrice;
        } else {
          pricePreview.style.display = 'none';
          return 0;
        }
      }

      // Check if popup form is valid
      function validatePopupForm() {
        const startTime = startTimeSelect.value;
        const endTime = endTimeSelect.value;
        const court = courtSelect.value;
        
        const isValid = startTime && endTime && court;
        submitBtn.disabled = !isValid;
        
        return isValid;
      }

      // Event listeners for popup form
      startTimeSelect.addEventListener('change', function() {
        calculatePopupPrice();
        validatePopupForm();
      });

      endTimeSelect.addEventListener('change', function() {
        // Kiểm tra thời gian hợp lệ
        const startTime = startTimeSelect.value;
        const endTime = endTimeSelect.value;
        
        if (startTime && endTime) {
          const start = new Date(`2000-01-01 ${startTime}`);
          const end = new Date(`2000-01-01 ${endTime}`);
          
          if (end <= start) {
            alert('Giờ kết thúc phải sau giờ bắt đầu!');
            endTimeSelect.value = '';
            return;
          }
        }
        
        calculatePopupPrice();
        validatePopupForm();
      });

      courtSelect.addEventListener('change', function() {
        updateFormTimeSlotAvailability();
        calculatePopupPrice();
        validatePopupForm();
      });

      // Form submission
      bookingForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (!validatePopupForm()) {
          alert('Vui lòng điền đầy đủ thông tin bắt buộc!');
          return;
        }

        // Show loading state
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang xử lý...';
        submitBtn.disabled = true;

        // Submit form
        this.submit();
      });

      // Initial calculation and availability check
      calculatePopupPrice();
      validatePopupForm();
      
      // Check availability when form opens
      setTimeout(() => {
        updateFormTimeSlotAvailability();
      }, 100);
    }
   }
