/**
 * LOTTE HOTEL HANOI - CLIENT INTERACTIONS JS
 * STT 37: Kiểm thử & hoàn thiện các chức năng JavaScript
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Menu Toggle + overlay close
    const mobileBtn    = document.getElementById('mobileMenuBtn');
    const mobileMenu   = document.getElementById('mobileNavDrawer');
    const mobileClose  = document.getElementById('mobileNavClose');
    const mobileOverlay = document.getElementById('mobileNavOverlay');

    function openMobileNav() {
        if (!mobileMenu) return;
        mobileMenu.classList.add('open');
        if (mobileOverlay) mobileOverlay.style.display = 'block';
        if (mobileBtn) mobileBtn.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
    }
    function closeMobileNav() {
        if (!mobileMenu) return;
        mobileMenu.classList.remove('open');
        if (mobileOverlay) mobileOverlay.style.display = 'none';
        if (mobileBtn) mobileBtn.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }

    if (mobileBtn)     mobileBtn.addEventListener('click', openMobileNav);
    if (mobileClose)   mobileClose.addEventListener('click', closeMobileNav);
    if (mobileOverlay) mobileOverlay.addEventListener('click', closeMobileNav);
    if (mobileMenu)    mobileMenu.querySelectorAll('a').forEach(link => link.addEventListener('click', closeMobileNav));

    // 2. User dropdown menu (desktop)
    const userMenuBtn  = document.querySelector('.user-menu-btn');
    const userDropdown = document.querySelector('.user-dropdown');
    if (userMenuBtn && userDropdown) {
        userMenuBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = userDropdown.classList.toggle('show');
            userMenuBtn.setAttribute('aria-expanded', String(isOpen));
        });
        document.addEventListener('click', () => {
            if (userDropdown.classList.contains('show')) {
                userDropdown.classList.remove('show');
                userMenuBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // 2.5. Unified Auth Tabs (Đăng nhập / Đăng ký)
    const authTabsWrap = document.querySelector('.js-auth-tabs');
    if (authTabsWrap) {
        const tabButtons = authTabsWrap.querySelectorAll('[data-auth-tab]');
        const switchButtons = document.querySelectorAll('[data-auth-switch]');
        const loginPanel = document.getElementById('authPanelLogin');
        const registerPanel = document.getElementById('authPanelRegister');
        const cardTitle = document.getElementById('authCardTitle');
        const cardSubtitle = document.getElementById('authCardSubtitle');

        const authCopy = {
            login: {
                title: 'Đăng nhập tài khoản',
                subtitle: 'Truy cập để quản lý đơn đặt phòng và danh sách phòng đã lưu.',
                docTitle: 'Đăng nhập tài khoản - LOTTE HOTEL HANOI',
            },
            register: {
                title: 'Đăng ký tài khoản',
                subtitle: 'Tạo tài khoản để theo dõi lịch sử đặt phòng và lưu hạng phòng yêu thích.',
                docTitle: 'Đăng ký tài khoản - LOTTE HOTEL HANOI',
            },
        };

        function setAuthTab(targetTab, updateUrl = true) {
            const isRegister = targetTab === 'register';
            tabButtons.forEach(btn => {
                const active = btn.dataset.authTab === targetTab;
                btn.classList.toggle('active', active);
                btn.setAttribute('aria-selected', String(active));
            });

            if (loginPanel) loginPanel.hidden = isRegister;
            if (registerPanel) registerPanel.hidden = !isRegister;

            const copy = isRegister ? authCopy.register : authCopy.login;
            if (cardTitle) cardTitle.textContent = copy.title;
            if (cardSubtitle) cardSubtitle.textContent = copy.subtitle;
            document.title = copy.docTitle;

            if (updateUrl && window.history && window.history.replaceState) {
                const baseUrl = window.BASE_URL || '';
                const nextPath = isRegister ? `${baseUrl}/login?tab=register` : `${baseUrl}/login`;
                window.history.replaceState(null, '', nextPath);
            }
        }

        tabButtons.forEach(btn => {
            btn.addEventListener('click', () => setAuthTab(btn.dataset.authTab));
        });
        switchButtons.forEach(btn => {
            btn.addEventListener('click', () => setAuthTab(btn.dataset.authSwitch));
        });
    }

    // 3. Wishlist Toggle AJAX
    document.querySelectorAll('.js-wishlist-btn').forEach(btn => {
        btn.addEventListener('click', async (e) => {
            e.preventDefault();
            const roomTypeId = btn.dataset.roomTypeId;
            if (!roomTypeId) return;

            try {
                const formData = new FormData();
                formData.append('room_type_id', roomTypeId);
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                if (csrfToken) formData.append('_csrf', csrfToken);

                const res = await fetch(`${window.BASE_URL || ''}/api/wishlist-toggle`, {
                    method: 'POST',
                    body: formData,
                });

                if (res.status === 401) {
                    showToast('Quý khách vui lòng đăng nhập để lưu phòng yêu thích.');
                    setTimeout(() => { window.location.href = `${window.BASE_URL || ''}/login`; }, 1200);
                    return;
                }

                const data = await res.json();
                if (data.success) {
                    document.querySelectorAll(`.js-wishlist-btn[data-room-type-id="${roomTypeId}"]`).forEach(targetBtn => {
                        targetBtn.classList.toggle('active', data.is_wishlisted);
                        targetBtn.setAttribute('title', data.is_wishlisted ? 'Đã lưu yêu thích' : 'Lưu vào yêu thích');
                        const labelSpan = targetBtn.querySelector('span');
                        if (labelSpan) {
                            labelSpan.textContent = data.is_wishlisted ? 'Đã lưu trong yêu thích' : 'Lưu vào phòng yêu thích';
                        }
                    });

                    const badge = document.getElementById('headerWishlistCount');
                    if (badge && typeof data.count === 'number') {
                        badge.textContent = String(data.count);
                        badge.style.display = data.count > 0 ? 'inline-grid' : 'none';
                    }

                    const pageCount = document.getElementById('wishlistPageCount');
                    if (pageCount && typeof data.count === 'number') {
                        pageCount.textContent = String(data.count);
                    }

                    if (!data.is_wishlisted) {
                        const card = btn.closest('.js-wishlist-card');
                        const grid = btn.closest('.js-wishlist-page-grid');
                        if (card && grid) {
                            card.remove();
                            if (grid.querySelectorAll('.js-wishlist-card').length === 0) {
                                window.location.reload();
                                return;
                            }
                        }
                    }

                    showToast(
                        data.message,
                        'success',
                        data.is_wishlisted ? { label: 'Xem danh sách', href: `${window.BASE_URL || ''}/wishlist` } : null
                    );
                } else {
                    showToast(data.message || 'Có lỗi xảy ra.', 'error');
                }
            } catch (err) {
                console.error('Wishlist error:', err);
                showToast('Lỗi kết nối. Vui lòng thử lại.', 'error');
            }
        });
    });

    // 4. Dynamic Price Calculation on Booking Page
    const bookingForm = document.getElementById('bookingForm');
    if (bookingForm) {
        initBookingCalculator();
    }

    const groupBookingForm = document.getElementById('groupBookingForm');
    if (groupBookingForm) {
        initGroupBookingCalculator();
    }

    // 5. Print Booking Receipt
    const printBtn = document.getElementById('printReceiptBtn');
    if (printBtn) {
        printBtn.addEventListener('click', () => {
            window.print();
        });
    }

    // 6. Image gallery click on detail page
    const mainImg = document.getElementById('detailMainImage');
    document.querySelectorAll('.js-gallery-thumb').forEach(thumb => {
        thumb.addEventListener('click', () => {
            if (mainImg) {
                mainImg.src = thumb.src;
                // Active state cho thumb được chọn
                document.querySelectorAll('.js-gallery-thumb').forEach(t => t.style.outline = '');
                thumb.style.outline = '2px solid var(--primary, #8c7962)';
            }
        });
    });

    // 7. Contact Form Validation (STT 33 & 37)
    initContactForm();

    // 8. Auto-dismiss flash alerts sau 5 giây
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });

    // 9. Smooth scroll cho anchor links (#)
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    // 10. About page gallery (STT 13)
    const aboutMainImg = document.getElementById('aboutMainImage');
    document.querySelectorAll('.js-about-thumb').forEach(thumb => {
        thumb.addEventListener('click', () => {
            if (aboutMainImg) {
                aboutMainImg.src = thumb.src;
                // Active state
                document.querySelectorAll('.about-thumb-item').forEach(item => {
                    item.style.borderColor = 'transparent';
                    item.style.opacity = '0.7';
                });
                const parentItem = thumb.closest('.about-thumb-item');
                if (parentItem) {
                    parentItem.style.borderColor = 'var(--primary)';
                    parentItem.style.opacity = '1';
                }
            }
        });
    });

    // 11. STT 38: Validate ngày check-out phải sau check-in
    const globalCheckIn  = document.getElementById('heroCheckIn')  || document.getElementById('filterCheckIn')  || document.getElementById('bookingCheckIn');
    const globalCheckOut = document.getElementById('heroCheckOut') || document.getElementById('filterCheckOut') || document.getElementById('bookingCheckOut');
    if (globalCheckIn && globalCheckOut) {
        globalCheckIn.addEventListener('change', () => {
            if (globalCheckIn.value >= globalCheckOut.value) {
                const nextDay = new Date(globalCheckIn.value);
                nextDay.setDate(nextDay.getDate() + 1);
                globalCheckOut.value = nextDay.toISOString().split('T')[0];
                globalCheckOut.min   = nextDay.toISOString().split('T')[0];
            } else {
                globalCheckOut.min = new Date(new Date(globalCheckIn.value).getTime() + 86400000).toISOString().split('T')[0];
            }
        });
    }
});

// ─── Contact Form Validation (STT 33 & 37) ───────────────────────────────────
function initContactForm() {
    const form       = document.getElementById('contactForm');
    const nameInput  = document.getElementById('contactName');
    const emailInput = document.getElementById('contactEmail');
    const msgInput   = document.getElementById('contactMessage');
    const charCount  = document.getElementById('charCount');
    const nameErr    = document.getElementById('nameError');
    const emailErr   = document.getElementById('emailError');
    const msgErr     = document.getElementById('messageError');
    const submitBtn  = document.getElementById('contactSubmitBtn');

    if (!form) return;

    // Đếm ký tự textarea
    if (msgInput && charCount) {
        msgInput.addEventListener('input', () => {
            const len = msgInput.value.length;
            charCount.textContent = len;
            charCount.style.color = len > 950 ? 'var(--danger)' : 'var(--text-muted)';
        });
    }

    // Real-time validation
    function validateName() {
        const ok = nameInput && nameInput.value.trim().length >= 2;
        if (nameErr) nameErr.style.display = ok ? 'none' : 'block';
        if (nameInput) nameInput.style.borderColor = ok ? '' : 'var(--danger)';
        return ok;
    }
    function validateEmail() {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        const ok = emailInput && re.test(emailInput.value.trim());
        if (emailErr) emailErr.style.display = ok ? 'none' : 'block';
        if (emailInput) emailInput.style.borderColor = ok ? '' : 'var(--danger)';
        return ok;
    }
    function validateMsg() {
        const ok = msgInput && msgInput.value.trim().length >= 10;
        if (msgErr) msgErr.style.display = ok ? 'none' : 'block';
        if (msgInput) msgInput.style.borderColor = ok ? '' : 'var(--danger)';
        return ok;
    }

    if (nameInput)  nameInput.addEventListener('blur', validateName);
    if (emailInput) emailInput.addEventListener('blur', validateEmail);
    if (msgInput)   msgInput.addEventListener('blur', validateMsg);

    // Submit
    form.addEventListener('submit', (e) => {
        const ok = validateName() & validateEmail() & validateMsg();
        if (!ok) {
            e.preventDefault();
            // Scroll tới lỗi đầu tiên
            const firstErr = form.querySelector('[style*="border-color: var(--danger)"]');
            if (firstErr) firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Đang gửi...';
        }
    });
}

// ─── Booking Price Calculator (STT 38) ───────────────────────────────────────
function initBookingCalculator() {
    const basePriceEl        = document.getElementById('calcBasePrice');
    const nightsEl           = document.getElementById('calcNights');
    const roomSubtotalEl     = document.getElementById('calcRoomSubtotal');
    const serviceSubtotalEl  = document.getElementById('calcServiceSubtotal');
    const discountEl         = document.getElementById('calcDiscount');
    const grandTotalEl       = document.getElementById('calcGrandTotal');
    const depositEl           = document.getElementById('calcDeposit');
    const remainingEl         = document.getElementById('calcRemaining');
    const adultsInput         = document.getElementById('bookingAdults');
    const childrenInput       = document.getElementById('bookingChildren');
    const roomQtyInput        = document.getElementById('bookingRoomQty');
    const ratePlanInput       = document.getElementById('bookingRatePlan');
    const roomQtyEl           = document.getElementById('calcRoomQty');
    const includedTaxEl       = document.getElementById('calcIncludedTax');
    const guestsInput         = document.getElementById('bookingGuests');
    const childrenAges        = document.getElementById('childrenAges');

    const checkInInput      = document.getElementById('bookingCheckIn');
    const checkOutInput     = document.getElementById('bookingCheckOut');
    const checkInTimeInput  = document.getElementById('bookingCheckInTime');
    const checkOutTimeInput = document.getElementById('bookingCheckOutTime');
    const summaryCheckInEl  = document.getElementById('summaryCheckIn');
    const summaryCheckOutEl = document.getElementById('summaryCheckOut');
    const availabilityBox   = document.getElementById('bookingAvailabilityBox');
    const submitBtn         = document.getElementById('bookingSubmitBtn');
    const basePrice         = parseFloat(basePriceEl ? basePriceEl.dataset.price : 0) || 0;

    function formatDateVi(isoDate) {
        if (!isoDate || !isoDate.includes('-')) return isoDate || '';
        const [y, m, d] = isoDate.split('-');
        return `${d}/${m}/${y}`;
    }

    function updateSummarySchedule() {
        if (summaryCheckInEl && checkInInput) {
            const t = checkInTimeInput ? checkInTimeInput.value : '14:00';
            summaryCheckInEl.textContent = `${formatDateVi(checkInInput.value)} · ${t}`;
        }
        if (summaryCheckOutEl && checkOutInput) {
            const t = checkOutTimeInput ? checkOutTimeInput.value : '12:00';
            summaryCheckOutEl.textContent = `${formatDateVi(checkOutInput.value)} · ${t}`;
        }
        const groupBookMoreLink = document.getElementById('groupBookMoreLink');
        if (groupBookMoreLink && checkInInput && checkOutInput) {
            const rtId = groupBookMoreLink.dataset.roomTypeId || '';
            const params = new URLSearchParams({
                room_type_id: rtId,
                check_in: checkInInput.value,
                check_out: checkOutInput.value,
            });
            groupBookMoreLink.href = `${window.BASE_URL || ''}/booking/group?${params.toString()}`;
        }
    }

    async function refreshBookingAvailability() {
        if (!availabilityBox || !checkInInput || !checkOutInput) return;
        const roomTypeId = availabilityBox.dataset.roomTypeId;
        if (!roomTypeId || !checkInInput.value || !checkOutInput.value) return;

        try {
            const url = `${window.BASE_URL || ''}/api/check-availability?room_type_id=${encodeURIComponent(roomTypeId)}&check_in=${encodeURIComponent(checkInInput.value)}&check_out=${encodeURIComponent(checkOutInput.value)}`;
            const res = await fetch(url, { cache: 'no-store' });
            const data = await res.json();
            const avail = Number(data.available_count ?? data.available ?? 0);

            if (avail > 0) {
                if (roomQtyInput) {
                    const prevQty = parseInt(roomQtyInput.value || '1', 10) || 1;
                    const maxRooms = Math.max(1, Math.min(5, avail));
                    roomQtyInput.innerHTML = '';
                    for (let q = 1; q <= maxRooms; q += 1) {
                        const opt = document.createElement('option');
                        opt.value = String(q);
                        opt.textContent = `${q} phòng`;
                        if (q === Math.min(prevQty, maxRooms)) opt.selected = true;
                        roomQtyInput.appendChild(opt);
                    }
                    syncGuestCapacityOptions();
                }
                availabilityBox.style.background = 'var(--success-bg)';
                availabilityBox.style.borderColor = '#bbf7d0';
                availabilityBox.style.color = 'var(--success)';
                availabilityBox.textContent = `Còn ${avail} phòng trống cho ngày nhận/trả phòng đã chọn.`;
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Xác nhận đặt phòng';
                }
            } else {
                availabilityBox.style.background = 'var(--danger-bg)';
                availabilityBox.style.borderColor = '#fecaca';
                availabilityBox.style.color = 'var(--danger)';
                availabilityBox.textContent = 'Hết phòng trống trong khoảng ngày này. Vui lòng chọn ngày Check-in / Check-out khác.';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Hết phòng ngày đã chọn';
                }
            }
        } catch (err) {
            // Keep existing state silently if network check fails
        }
    }

    async function refreshDynamicPricing() {
        if (!availabilityBox || !checkInInput || !checkOutInput) return;
        const roomTypeId = availabilityBox.dataset.roomTypeId;
        const roomQty = roomQtyInput ? (parseInt(roomQtyInput.value || '1', 10) || 1) : 1;
        if (!roomTypeId || !checkInInput.value || !checkOutInput.value) return;
        try {
            const url = `${window.BASE_URL || ''}/api/calculate-price?room_type_id=${encodeURIComponent(roomTypeId)}&check_in=${encodeURIComponent(checkInInput.value)}&check_out=${encodeURIComponent(checkOutInput.value)}&room_quantity=${roomQty}`;
            const res = await fetch(url, { cache: 'no-store' });
            const data = await res.json();
            if (data.success && roomSubtotalEl) {
                roomSubtotalEl.dataset.dynamicSubtotal = String(data.room_subtotal || 0);
                const breakdownBox = document.getElementById('nightPricingBreakdown');
                if (breakdownBox && Array.isArray(data.breakdown)) {
                    breakdownBox.innerHTML = data.breakdown.map(nb => `
                        <div style="display:flex;justify-content:space-between;gap:8px;">
                            <span>${nb.display_date} (${nb.label})</span>
                            <strong class="tabular-nums" style="color:var(--dark);">${formatCurrency(nb.price)}</strong>
                        </div>
                    `).join('');
                }
                recalculate();
            }
        } catch (err) {}
    }

    let appliedDiscount = 0;

    function clearAppliedVoucher(message = '') {
        appliedDiscount = 0;
        if (discountEl) discountEl.textContent = formatCurrency(0);
        if (voucherMsg && message) {
            voucherMsg.className = 'voucher-msg-error';
            voucherMsg.textContent = message;
        }
    }

    function recalculate() {
        if (!checkInInput || !checkOutInput) return;

        const inDate  = new Date(checkInInput.value);
        const outDate = new Date(checkOutInput.value);

        let nights = 1;
        if (inDate && outDate && outDate > inDate) {
            const diffTime = Math.abs(outDate - inDate);
            nights = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) || 1;
        }

        if (nightsEl) nightsEl.textContent = nights;
        const roomQty = roomQtyInput ? (parseInt(roomQtyInput.value || '1', 10) || 1) : 1;
        if (roomQtyEl) roomQtyEl.textContent = roomQty;

        const dynamicSub = parseFloat(roomSubtotalEl?.dataset.dynamicSubtotal || '');
        const roomSub = Number.isFinite(dynamicSub) && dynamicSub > 0 ? dynamicSub : (basePrice * nights * roomQty);
        if (roomSubtotalEl) roomSubtotalEl.textContent = formatCurrency(roomSub);
        if (includedTaxEl) includedTaxEl.textContent = formatCurrency(Math.round(roomSub * (0.13 / 1.13)));

        const isNonRefundable = ratePlanInput && ratePlanInput.value === 'non_refundable';
        const ratePlanDiscount = isNonRefundable ? Math.round(roomSub * 0.05) : 0;
        const loyaltyRate = parseFloat(basePriceEl ? (basePriceEl.dataset.loyaltyRate || '0') : '0') || 0;
        const loyaltyDiscount = loyaltyRate > 0 ? Math.round(roomSub * (loyaltyRate / 100)) : 0;
        const totalDiscount = Math.min(roomSub, appliedDiscount + ratePlanDiscount + loyaltyDiscount);
        if (discountEl) discountEl.textContent = totalDiscount > 0 ? ('-' + formatCurrency(totalDiscount)) : formatCurrency(0);

        // Services
        let servicesTotal = 0;
        document.querySelectorAll('.js-service-check:checked').forEach(cb => {
            const srvPrice = parseFloat(cb.dataset.price) || 0;
            const srvId    = cb.value;
            const qtyInput = document.getElementById(`service_qty_${srvId}`);
            const qty      = qtyInput ? (parseInt(qtyInput.value) || 1) : 1;
            servicesTotal += srvPrice * qty;
        });

        if (serviceSubtotalEl) serviceSubtotalEl.textContent = formatCurrency(servicesTotal);

        const grand = Math.max(0, roomSub - totalDiscount + servicesTotal);
        if (grandTotalEl) grandTotalEl.textContent = formatCurrency(grand);
        const selectedMethod = document.querySelector('input[name="payment_method"]:checked')?.value || 'online';
        const onlinePayMode = document.querySelector('input[name="online_pay_mode"]:checked')?.value || 'deposit';
        const isFullOnline = selectedMethod === 'online' && onlinePayMode === 'full';
        const deposit = isFullOnline ? grand : Math.round(grand * 0.30);
        const depositLabel = document.getElementById('calcDepositLabel');
        const sepayModePct = document.getElementById('sepayModePct');
        const onlinePayModeRow = document.getElementById('onlinePayModeRow');
        if (onlinePayModeRow) onlinePayModeRow.style.display = selectedMethod === 'online' ? 'flex' : 'none';
        if (depositLabel) depositLabel.textContent = isFullOnline ? 'Thanh toán online (100%):' : 'Cọc 30% qua SePay (trong 24h):';
        if (sepayModePct) sepayModePct.textContent = isFullOnline ? '100%' : '30%';
        if (depositEl) depositEl.textContent = formatCurrency(deposit);
        if (remainingEl) remainingEl.textContent = formatCurrency(grand - deposit);
        if (guestsInput) guestsInput.value = (parseInt(adultsInput?.value || '1', 10) || 1) + (parseInt(childrenInput?.value || '0', 10) || 0);

        const sepayBox = document.getElementById('sepayInlinePreview');
        const sepayQr = document.getElementById('sepayPreviewQr');
        const sepayDep = document.getElementById('sepayPreviewDeposit');
        if (sepayBox) {
            sepayBox.style.display = 'flex';
        }
        if (sepayDep) {
            sepayDep.textContent = formatCurrency(deposit);
        }
        if (sepayQr) {
            const params = new URLSearchParams({
                bank: sepayQr.dataset.bank || 'TPBank',
                acc: sepayQr.dataset.acc || '38386230507',
                template: 'compact',
                amount: String(deposit),
                showinfo: 'true',
                fullacc: 'true',
                holder: sepayQr.dataset.holder || 'TRAN HUY PHUC',
                store: sepayQr.dataset.store || 'LOTTE HOTEL HANOI',
            });
            const nextSrc = `${sepayQr.dataset.baseUrl || 'https://vietqr.app/img'}?${params.toString()}`;
            if (sepayQr.dataset.lastSrc !== nextSrc) {
                sepayQr.dataset.lastSrc = nextSrc;
                sepayQr.src = nextSrc;
            }
        }
    }

    document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
        radio.addEventListener('change', () => {
            document.querySelectorAll('.payment-radio-card').forEach(card => card.classList.remove('active'));
            const card = radio.closest('.payment-radio-card');
            if (card) card.classList.add('active');
            recalculate();
        });
    });

    document.querySelectorAll('input[name="online_pay_mode"]').forEach(radio => {
        radio.addEventListener('change', recalculate);
    });

    function renderChildrenAges() {
        if (!childrenAges || !childrenInput) return;
        const count = parseInt(childrenInput.value || '0', 10) || 0;
        childrenAges.innerHTML = '';
        for (let i = 0; i < count; i += 1) {
            const wrapper = document.createElement('div');
            wrapper.className = 'form-group';
            wrapper.innerHTML = `<label class="form-label" for="childAge${i}">Tuổi trẻ em ${i + 1}</label><input class="form-control" id="childAge${i}" name="children_ages[]" type="number" min="0" max="11" required placeholder="0–11">`;
            childrenAges.appendChild(wrapper);
        }
        recalculate();
    }

    function syncGuestCapacityOptions() {
        if (!roomQtyInput || !adultsInput || !childrenInput) return;
        const maxPerRoom = parseInt(roomQtyInput.dataset.maxGuestsPerRoom || '2', 10) || 2;
        const roomQty = parseInt(roomQtyInput.value || '1', 10) || 1;
        const maxTotal = maxPerRoom * roomQty;

        const curAdults = parseInt(adultsInput.value || '1', 10) || 1;
        adultsInput.innerHTML = '';
        for (let i = 1; i <= maxTotal; i += 1) {
            const opt = document.createElement('option');
            opt.value = String(i);
            opt.textContent = `${i} người lớn`;
            if (i === Math.min(curAdults, maxTotal)) opt.selected = true;
            adultsInput.appendChild(opt);
        }

        const curChildren = parseInt(childrenInput.value || '0', 10) || 0;
        childrenInput.innerHTML = '';
        for (let i = 0; i <= Math.max(0, maxTotal - 1); i += 1) {
            const opt = document.createElement('option');
            opt.value = String(i);
            opt.textContent = `${i} trẻ em`;
            if (i === Math.min(curChildren, Math.max(0, maxTotal - 1))) opt.selected = true;
            childrenInput.appendChild(opt);
        }
    }

    roomQtyInput?.addEventListener('change', () => {
        syncGuestCapacityOptions();
        renderChildrenAges();
        refreshDynamicPricing();
    });
    ratePlanInput?.addEventListener('change', recalculate);
    adultsInput?.addEventListener('change', recalculate);
    childrenInput?.addEventListener('change', renderChildrenAges);
    renderChildrenAges();

    // Check-in/out validation tự động
    if (checkInInput && checkOutInput) {
        checkInInput.addEventListener('change', () => {
            if (checkInInput.value >= checkOutInput.value) {
                const next = new Date(checkInInput.value);
                next.setDate(next.getDate() + 1);
                checkOutInput.value = next.toISOString().split('T')[0];
                checkOutInput.min   = next.toISOString().split('T')[0];
            } else if (checkInInput.value) {
                const next = new Date(checkInInput.value);
                next.setDate(next.getDate() + 1);
                checkOutInput.min = next.toISOString().split('T')[0];
            }
            clearAppliedVoucher('Ngày lưu trú đã thay đổi. Vui lòng áp dụng lại mã ưu đãi.');
            updateSummarySchedule();
            refreshBookingAvailability();
            refreshDynamicPricing();
        });
        checkOutInput.addEventListener('change', () => {
            clearAppliedVoucher('Ngày lưu trú đã thay đổi. Vui lòng áp dụng lại mã ưu đãi.');
            updateSummarySchedule();
            refreshBookingAvailability();
            refreshDynamicPricing();
        });
    }
    checkInTimeInput?.addEventListener('change', updateSummarySchedule);
    checkOutTimeInput?.addEventListener('change', updateSummarySchedule);
    updateSummarySchedule();

    document.querySelectorAll('.js-service-check').forEach(cb => {
        cb.addEventListener('change', (e) => {
            const itemCard = cb.closest('.service-check-item');
            if (itemCard) itemCard.classList.toggle('selected', cb.checked);

            const srvId   = cb.value;
            const qtyWrap = document.getElementById(`qty_wrap_${srvId}`);
            if (qtyWrap) qtyWrap.style.display = cb.checked ? 'flex' : 'none';

            recalculate();
        });
    });

    document.querySelectorAll('.js-service-qty').forEach(qtyInput => {
        qtyInput.addEventListener('input', recalculate);
    });

    // Voucher AJAX
    const applyVoucherBtn = document.getElementById('applyVoucherBtn');
    const voucherInput    = document.getElementById('voucherCodeInput');
    const voucherMsg      = document.getElementById('voucherMessage');

    if (applyVoucherBtn && voucherInput) {
        applyVoucherBtn.addEventListener('click', async () => {
            const code = voucherInput.value.trim().toUpperCase();
            voucherInput.value = code;
            if (!code) {
                if (voucherMsg) { voucherMsg.className = 'voucher-msg-error'; voucherMsg.textContent = 'Vui lòng nhập mã ưu đãi.'; }
                return;
            }

            const inDate  = new Date(checkInInput ? checkInInput.value : '');
            const outDate = new Date(checkOutInput ? checkOutInput.value : '');
            const diffMs  = Math.abs(outDate - inDate);
            const nights  = Math.max(1, Math.ceil(diffMs / (1000 * 60 * 60 * 24)) || 1);
            const subtotal = basePrice * nights;

            const formData = new FormData();
            formData.append('code', code);
            formData.append('subtotal', subtotal);
            const csrfInput = document.querySelector('#bookingForm input[name="_csrf"]');
            if (csrfInput) formData.append('_csrf', csrfInput.value);

            try {
                applyVoucherBtn.disabled    = true;
                applyVoucherBtn.textContent = 'Đang kiểm tra...';

                const res  = await fetch(`${window.BASE_URL || ''}/api/check-promotion`, { method: 'POST', body: formData });
                const data = await res.json();

                if (!res.ok) {
                    throw new Error(data.message || 'Không thể kiểm tra mã ưu đãi.');
                }

                if (data.valid) {
                    appliedDiscount = parseFloat(data.discount) || 0;
                    if (discountEl)  discountEl.textContent = '-' + formatCurrency(appliedDiscount);
                    if (voucherMsg) {
                        voucherMsg.className  = 'voucher-msg-success';
                        voucherMsg.textContent = `Đã áp dụng mã, giảm ${formatCurrency(appliedDiscount)}`;
                    }
                } else {
                    appliedDiscount = 0;
                    if (discountEl)  discountEl.textContent = formatCurrency(0);
                    if (voucherMsg) {
                        voucherMsg.className  = 'voucher-msg-error';
                        voucherMsg.textContent = data.message || 'Mã ưu đãi không hợp lệ.';
                    }
                }
                recalculate();
            } catch (err) {
                console.error('Voucher error:', err);
                if (voucherMsg) { voucherMsg.className = 'voucher-msg-error'; voucherMsg.textContent = 'Lỗi kết nối. Vui lòng thử lại.'; }
            } finally {
                applyVoucherBtn.disabled    = false;
                applyVoucherBtn.textContent = 'Áp dụng';
            }
        });
    }

    recalculate();
}

// ─── Group Booking Calculator ─────────────────────────────────────────────────
function initGroupBookingCalculator() {
    const checkInInput      = document.getElementById('groupCheckIn');
    const checkOutInput     = document.getElementById('groupCheckOut');
    const checkInTimeInput  = document.getElementById('groupCheckInTime');
    const checkOutTimeInput = document.getElementById('groupCheckOutTime');
    const adultsInput       = document.getElementById('groupAdults');
    const childrenInput     = document.getElementById('groupChildren');
    const childrenAges      = document.getElementById('groupChildrenAges');
    const ratePlanInput     = document.getElementById('groupRatePlan');
    const capacityHint      = document.getElementById('groupCapacityHint');

    const summaryRoomsList  = document.getElementById('groupSummaryRoomsList');
    const summaryCheckIn    = document.getElementById('groupSummaryCheckIn');
    const summaryCheckOut   = document.getElementById('groupSummaryCheckOut');
    const nightsEl          = document.getElementById('groupCalcNights');
    const totalRoomsEl      = document.getElementById('groupSummaryTotalRooms');
    const capacityEl        = document.getElementById('groupSummaryCapacity');
    const loyaltyRow        = document.getElementById('groupLoyaltyRow');
    const roomSubtotalEl    = document.getElementById('groupCalcRoomSubtotal');
    const includedTaxEl     = document.getElementById('groupCalcIncludedTax');
    const serviceSubtotalEl = document.getElementById('groupCalcServiceSubtotal');
    const discountEl        = document.getElementById('groupCalcDiscount');
    const grandTotalEl      = document.getElementById('groupCalcGrandTotal');
    const depositLabelEl    = document.getElementById('groupCalcDepositLabel');
    const depositEl         = document.getElementById('groupCalcDeposit');
    const remainingEl       = document.getElementById('groupCalcRemaining');
    const submitBtn         = document.getElementById('groupBookingSubmitBtn');

    const applyVoucherBtn   = document.getElementById('applyGroupVoucherBtn');
    const voucherInput      = document.getElementById('groupVoucherInput');
    const voucherMsg        = document.getElementById('groupVoucherMessage');

    let appliedDiscount = 0;

    function formatDateVi(isoDate) {
        if (!isoDate || !isoDate.includes('-')) return isoDate || '';
        const [y, m, d] = isoDate.split('-');
        return `${d}/${m}/${y}`;
    }

    function updateScheduleText() {
        if (summaryCheckIn && checkInInput) {
            const t = checkInTimeInput ? checkInTimeInput.value : '14:00';
            summaryCheckIn.textContent = `${formatDateVi(checkInInput.value)} · ${t}`;
        }
        if (summaryCheckOut && checkOutInput) {
            const t = checkOutTimeInput ? checkOutTimeInput.value : '12:00';
            summaryCheckOut.textContent = `${formatDateVi(checkOutInput.value)} · ${t}`;
        }
    }

    function renderChildrenAges() {
        if (!childrenAges || !childrenInput) return;
        const count = Math.max(0, Math.min(254, parseInt(childrenInput.value || '0', 10) || 0));
        childrenAges.innerHTML = '';
        for (let i = 0; i < count; i += 1) {
            const wrapper = document.createElement('div');
            wrapper.className = 'form-group';
            wrapper.innerHTML = `<label class="form-label" for="groupChildAge${i}">Tuổi trẻ em ${i + 1}</label><input class="form-control" id="groupChildAge${i}" name="children_ages[]" type="number" min="0" max="11" required placeholder="0–11">`;
            childrenAges.appendChild(wrapper);
        }
        recalculate();
    }

    async function refreshGroupAvailability() {
        if (!checkInInput || !checkOutInput || !checkInInput.value || !checkOutInput.value) return;
        try {
            const url = `${window.BASE_URL || ''}/api/group-availability?check_in=${encodeURIComponent(checkInInput.value)}&check_out=${encodeURIComponent(checkOutInput.value)}`;
            const res = await fetch(url, { cache: 'no-store' });
            const data = await res.json();
            if (!data.success || !data.available_by_type) return;

            document.querySelectorAll('.group-room-row').forEach(row => {
                const rtId = row.dataset.roomTypeId;
                const avail = Number(data.available_by_type[rtId] ?? 0);
                row.dataset.available = String(avail);

                const badge = row.querySelector('.js-group-avail-badge');
                if (badge) {
                    badge.className = `status-badge js-group-avail-badge ${avail > 0 ? 'status-confirmed' : 'status-cancelled'}`;
                    badge.textContent = avail > 0 ? `Còn ${avail} phòng trống` : 'Hết phòng';
                }

                const qtyInput = row.querySelector('.js-group-room-qty');
                const minusBtn = row.querySelector('.js-group-qty-minus');
                const plusBtn  = row.querySelector('.js-group-qty-plus');
                if (qtyInput) {
                    qtyInput.max = String(avail);
                    const cur = parseInt(qtyInput.value || '0', 10) || 0;
                    if (cur > avail) qtyInput.value = String(avail);
                    qtyInput.disabled = avail <= 0;
                }
                if (minusBtn) minusBtn.disabled = avail <= 0;
                if (plusBtn) plusBtn.disabled = avail <= 0;
            });

            recalculate();
        } catch (err) {
            // Keep existing counts if network fails
        }
    }

    function clearVoucher(message = '') {
        appliedDiscount = 0;
        if (voucherMsg && message) {
            voucherMsg.className = 'voucher-msg-error';
            voucherMsg.textContent = message;
        }
    }

    function recalculate() {
        let nights = 1;
        if (checkInInput && checkOutInput && checkInInput.value && checkOutInput.value) {
            const inD = new Date(checkInInput.value);
            const outD = new Date(checkOutInput.value);
            if (outD > inD) {
                nights = Math.max(1, Math.ceil((outD - inD) / (1000 * 60 * 60 * 24)));
            }
        }
        if (nightsEl) nightsEl.textContent = String(nights);

        let totalRooms = 0;
        let totalCapacity = 0;
        let roomSubtotal = 0;
        const selectedLines = [];

        document.querySelectorAll('.group-room-row').forEach(row => {
            const qtyInput = row.querySelector('.js-group-room-qty');
            const maxAvail = parseInt(row.dataset.available || '0', 10) || 0;
            let qty = Math.max(0, parseInt(qtyInput ? qtyInput.value : '0', 10) || 0);
            if (qty > maxAvail) {
                qty = maxAvail;
                if (qtyInput) qtyInput.value = String(qty);
            }

            row.classList.toggle('is-highlighted', qty > 0);
            if (qty > 0) {
                const name = row.dataset.name || 'Phòng';
                const price = parseFloat(row.dataset.price || '0') || 0;
                const maxPerRoom = parseInt(row.dataset.maxGuests || '2', 10) || 2;
                const lineTotal = price * qty * nights;
                totalRooms += qty;
                totalCapacity += maxPerRoom * qty;
                roomSubtotal += lineTotal;
                selectedLines.push({ name, qty, lineTotal });
            }
        });

        if (summaryRoomsList) {
            if (selectedLines.length === 0) {
                summaryRoomsList.innerHTML = '<span style="color: var(--text-muted);">Chưa chọn phòng nào.</span>';
            } else {
                summaryRoomsList.innerHTML = '';
                selectedLines.forEach(item => {
                    const div = document.createElement('div');
                    div.className = 'group-summary-item tabular-nums';
                    div.innerHTML = `<span><strong>${item.qty}×</strong> ${item.name}</span><strong>${formatCurrency(item.lineTotal)}</strong>`;
                    summaryRoomsList.appendChild(div);
                });
            }
        }

        if (totalRoomsEl) totalRoomsEl.textContent = String(totalRooms);
        if (capacityEl) capacityEl.textContent = `${totalCapacity} khách`;
        if (roomSubtotalEl) roomSubtotalEl.textContent = formatCurrency(roomSubtotal);
        if (includedTaxEl) includedTaxEl.textContent = formatCurrency(Math.round(roomSubtotal * (0.13 / 1.13)));

        const totalAdults = Math.max(1, parseInt(adultsInput?.value || '1', 10) || 1);
        const totalChildren = Math.max(0, parseInt(childrenInput?.value || '0', 10) || 0);
        const totalGuests = totalAdults + totalChildren;

        const isNonRefundable = ratePlanInput && ratePlanInput.value === 'non_refundable';
        const ratePlanDiscount = isNonRefundable ? Math.round(roomSubtotal * 0.05) : 0;
        const loyaltyRate = parseFloat(loyaltyRow ? (loyaltyRow.dataset.loyaltyRate || '0') : '0') || 0;
        const loyaltyDiscount = loyaltyRate > 0 ? Math.round(roomSubtotal * (loyaltyRate / 100)) : 0;
        const totalDiscount = Math.min(roomSubtotal, appliedDiscount + ratePlanDiscount + loyaltyDiscount);
        if (discountEl) discountEl.textContent = totalDiscount > 0 ? ('-' + formatCurrency(totalDiscount)) : formatCurrency(0);

        let servicesTotal = 0;
        document.querySelectorAll('.js-group-service-check:checked').forEach(cb => {
            const price = parseFloat(cb.dataset.price || '0') || 0;
            const qtyEl = document.getElementById(`grp_service_qty_${cb.value}`);
            const qty = Math.max(1, parseInt(qtyEl ? qtyEl.value : '1', 10) || 1);
            servicesTotal += price * qty;
        });
        if (serviceSubtotalEl) serviceSubtotalEl.textContent = formatCurrency(servicesTotal);

        const grandTotal = Math.max(0, roomSubtotal - totalDiscount + servicesTotal);
        if (grandTotalEl) grandTotalEl.textContent = formatCurrency(grandTotal);

        const selectedMethod = document.querySelector('#groupBookingForm input[name="payment_method"]:checked')?.value || 'online';
        const onlinePayMode = document.querySelector('#groupBookingForm input[name="online_pay_mode"]:checked')?.value || 'deposit';
        const isFullOnline = selectedMethod === 'online' && onlinePayMode === 'full';
        const deposit = selectedMethod === 'online' ? (isFullOnline ? grandTotal : Math.round(grandTotal * 0.30)) : 0;

        if (depositLabelEl) depositLabelEl.textContent = isFullOnline ? 'Thanh toán online (100%):' : 'Tiền cọc online (30%):';
        if (depositEl) depositEl.textContent = formatCurrency(deposit);
        if (remainingEl) remainingEl.textContent = formatCurrency(grandTotal - deposit);

        const sepayBox = document.getElementById('groupSepayInlinePreview');
        const sepayQr  = document.getElementById('groupSepayPreviewQr');
        const sepayDep = document.getElementById('groupSepayPreviewDeposit');
        const sepayPct = document.getElementById('groupSepayModePct');
        if (sepayBox) sepayBox.style.display = selectedMethod === 'online' ? 'flex' : 'none';
        if (sepayPct) sepayPct.textContent = isFullOnline ? '100%' : '30%';
        if (sepayDep) sepayDep.textContent = formatCurrency(deposit);
        if (sepayQr && selectedMethod === 'online') {
            const params = new URLSearchParams({
                bank: sepayQr.dataset.bank || 'TPBank',
                acc: sepayQr.dataset.acc || '38386230507',
                template: 'compact',
                amount: String(deposit),
                showinfo: 'true',
                fullacc: 'true',
                holder: sepayQr.dataset.holder || 'TRAN HUY PHUC',
                store: sepayQr.dataset.store || 'LOTTE HOTEL HANOI',
            });
            const nextSrc = `${sepayQr.dataset.baseUrl || 'https://vietqr.app/img'}?${params.toString()}`;
            if (sepayQr.dataset.lastSrc !== nextSrc) {
                sepayQr.dataset.lastSrc = nextSrc;
                sepayQr.src = nextSrc;
            }
        }

        const hasRooms = totalRooms > 0;
        const capacityOk = totalGuests <= totalCapacity;
        const guestsWithinLimit = totalGuests <= 255;

        if (capacityHint) {
            if (!hasRooms) {
                capacityHint.style.background = 'var(--primary-soft)';
                capacityHint.style.borderColor = 'var(--border)';
                capacityHint.style.color = 'var(--dark)';
                capacityHint.textContent = `Đoàn hiện có ${totalGuests} khách. Vui lòng chọn số lượng phòng ở mục 2 với tổng sức chứa tối thiểu ${totalGuests} khách.`;
            } else if (!guestsWithinLimit) {
                capacityHint.style.background = 'var(--danger-bg)';
                capacityHint.style.borderColor = '#fecaca';
                capacityHint.style.color = 'var(--danger)';
                capacityHint.textContent = 'Tổng số khách một đơn trực tuyến tối đa 255 khách. Với đoàn lớn hơn, vui lòng liên hệ trực tiếp bộ phận Khách đoàn.';
            } else if (!capacityOk) {
                capacityHint.style.background = 'var(--danger-bg)';
                capacityHint.style.borderColor = '#fecaca';
                capacityHint.style.color = 'var(--danger)';
                capacityHint.textContent = `Số phòng đã chọn (${totalRooms} phòng) chứa tối đa ${totalCapacity} khách, chưa đủ cho ${totalGuests} khách. Vui lòng chọn thêm phòng.`;
            } else {
                capacityHint.style.background = 'var(--success-bg)';
                capacityHint.style.borderColor = '#bbf7d0';
                capacityHint.style.color = 'var(--success)';
                capacityHint.textContent = `Đã chọn ${totalRooms} phòng (sức chứa tối đa ${totalCapacity} khách) — phù hợp cho đoàn ${totalGuests} khách.`;
            }
        }

        if (submitBtn) {
            const canSubmit = hasRooms && capacityOk && guestsWithinLimit;
            submitBtn.disabled = !canSubmit;
            if (!hasRooms) {
                submitBtn.textContent = 'Chọn phòng để đặt đoàn';
            } else if (!capacityOk || !guestsWithinLimit) {
                submitBtn.textContent = 'Vui lòng chọn thêm phòng';
            } else {
                submitBtn.textContent = `Xác nhận đặt ${totalRooms} phòng cho đoàn`;
            }
        }
    }

    document.querySelectorAll('.group-room-row').forEach(row => {
        const qtyInput = row.querySelector('.js-group-room-qty');
        const minusBtn = row.querySelector('.js-group-qty-minus');
        const plusBtn  = row.querySelector('.js-group-qty-plus');

        minusBtn?.addEventListener('click', () => {
            if (!qtyInput) return;
            const cur = parseInt(qtyInput.value || '0', 10) || 0;
            qtyInput.value = String(Math.max(0, cur - 1));
            recalculate();
        });
        plusBtn?.addEventListener('click', () => {
            if (!qtyInput) return;
            const max = parseInt(row.dataset.available || '0', 10) || 0;
            const cur = parseInt(qtyInput.value || '0', 10) || 0;
            qtyInput.value = String(Math.min(max, cur + 1));
            recalculate();
        });
        qtyInput?.addEventListener('input', recalculate);
    });

    if (checkInInput && checkOutInput) {
        checkInInput.addEventListener('change', () => {
            if (checkInInput.value >= checkOutInput.value) {
                const next = new Date(checkInInput.value);
                next.setDate(next.getDate() + 1);
                checkOutInput.value = next.toISOString().split('T')[0];
                checkOutInput.min   = next.toISOString().split('T')[0];
            } else if (checkInInput.value) {
                const next = new Date(checkInInput.value);
                next.setDate(next.getDate() + 1);
                checkOutInput.min = next.toISOString().split('T')[0];
            }
            clearVoucher('Ngày lưu trú đã thay đổi. Vui lòng áp dụng lại mã ưu đãi.');
            updateScheduleText();
            refreshGroupAvailability();
        });
        checkOutInput.addEventListener('change', () => {
            clearVoucher('Ngày lưu trú đã thay đổi. Vui lòng áp dụng lại mã ưu đãi.');
            updateScheduleText();
            refreshGroupAvailability();
        });
    }

    checkInTimeInput?.addEventListener('change', updateScheduleText);
    checkOutTimeInput?.addEventListener('change', updateScheduleText);
    adultsInput?.addEventListener('input', recalculate);
    childrenInput?.addEventListener('input', renderChildrenAges);
    ratePlanInput?.addEventListener('change', recalculate);

    document.querySelectorAll('.js-group-service-check').forEach(cb => {
        cb.addEventListener('change', () => {
            const card = cb.closest('.service-check-item');
            if (card) card.classList.toggle('selected', cb.checked);
            const wrap = document.getElementById(`grp_qty_wrap_${cb.value}`);
            if (wrap) wrap.style.display = cb.checked ? 'flex' : 'none';
            recalculate();
        });
    });
    document.querySelectorAll('.js-group-service-qty').forEach(el => el.addEventListener('input', recalculate));

    document.querySelectorAll('#groupBookingForm input[name="payment_method"]').forEach(radio => {
        radio.addEventListener('change', () => {
            document.querySelectorAll('#groupBookingForm .payment-radio-card').forEach(c => c.classList.remove('active'));
            radio.closest('.payment-radio-card')?.classList.add('active');
            recalculate();
        });
    });
    document.querySelectorAll('#groupBookingForm input[name="online_pay_mode"]').forEach(radio => {
        radio.addEventListener('change', recalculate);
    });

    if (applyVoucherBtn && voucherInput) {
        applyVoucherBtn.addEventListener('click', async () => {
            const code = voucherInput.value.trim().toUpperCase();
            voucherInput.value = code;
            if (!code) {
                if (voucherMsg) { voucherMsg.className = 'voucher-msg-error'; voucherMsg.textContent = 'Vui lòng nhập mã ưu đãi.'; }
                return;
            }

            let nights = 1;
            if (checkInInput && checkOutInput && checkInInput.value && checkOutInput.value) {
                const inD = new Date(checkInInput.value);
                const outD = new Date(checkOutInput.value);
                if (outD > inD) nights = Math.max(1, Math.ceil((outD - inD) / (1000 * 60 * 60 * 24)));
            }
            let subtotal = 0;
            document.querySelectorAll('.group-room-row').forEach(row => {
                const qty = parseInt(row.querySelector('.js-group-room-qty')?.value || '0', 10) || 0;
                const price = parseFloat(row.dataset.price || '0') || 0;
                subtotal += price * qty * nights;
            });
            if (subtotal <= 0) {
                if (voucherMsg) { voucherMsg.className = 'voucher-msg-error'; voucherMsg.textContent = 'Vui lòng chọn phòng trước khi áp dụng mã.'; }
                return;
            }

            const formData = new FormData();
            formData.append('code', code);
            formData.append('subtotal', String(subtotal));
            const csrfInput = document.querySelector('#groupBookingForm input[name="_csrf"]');
            if (csrfInput) formData.append('_csrf', csrfInput.value);

            try {
                applyVoucherBtn.disabled = true;
                applyVoucherBtn.textContent = 'Đang kiểm tra...';
                const res = await fetch(`${window.BASE_URL || ''}/api/check-promotion`, { method: 'POST', body: formData });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Không thể kiểm tra mã ưu đãi.');

                if (data.valid) {
                    appliedDiscount = parseFloat(data.discount) || 0;
                    if (voucherMsg) {
                        voucherMsg.className = 'voucher-msg-success';
                        voucherMsg.textContent = `Đã áp dụng mã, giảm ${formatCurrency(appliedDiscount)}`;
                    }
                } else {
                    appliedDiscount = 0;
                    if (voucherMsg) {
                        voucherMsg.className = 'voucher-msg-error';
                        voucherMsg.textContent = data.message || 'Mã ưu đãi không hợp lệ.';
                    }
                }
                recalculate();
            } catch (err) {
                if (voucherMsg) { voucherMsg.className = 'voucher-msg-error'; voucherMsg.textContent = 'Lỗi kết nối. Vui lòng thử lại.'; }
            } finally {
                applyVoucherBtn.disabled = false;
                applyVoucherBtn.textContent = 'Áp dụng';
            }
        });
    }

    updateScheduleText();
    renderChildrenAges();
    recalculate();
}

// ─── Helpers ─────────────────────────────────────────────────────────────────
function formatCurrency(num) {
    return new Intl.NumberFormat('vi-VN').format(Math.round(num)) + ' ₫';
}

function showToast(msg, type = 'success', action = null) {
    let toast = document.getElementById('siteToast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'siteToast';
        toast.style.cssText = `
            position: fixed;
            bottom: 24px;
            right: 24px;
            max-width: 340px;
            background: #161513;
            color: #fff;
            padding: 12px 16px;
            border-radius: 8px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.2);
            font-size: 14px;
            z-index: 9999;
            transition: opacity 0.25s, transform 0.25s;
            border-left: 3px solid #78654e;
            line-height: 1.4;
            display: flex;
            align-items: center;
            gap: 12px;
        `;
        document.body.appendChild(toast);
    }
    toast.style.borderLeftColor = type === 'error' ? '#b91c1c' : '#78654e';
    toast.innerHTML = '';
    const textSpan = document.createElement('span');
    textSpan.textContent = msg;
    toast.appendChild(textSpan);
    if (action && action.href && action.label) {
        const link = document.createElement('a');
        link.href = action.href;
        link.textContent = action.label;
        link.style.cssText = 'color:#e5d6be;font-weight:500;white-space:nowrap;text-decoration:underline;margin-left:auto;';
        toast.appendChild(link);
    }
    toast.style.opacity   = '1';
    toast.style.transform = 'translateY(0)';
    toast.style.display   = 'flex';

    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => {
        toast.style.opacity   = '0';
        toast.style.transform = 'translateY(8px)';
        setTimeout(() => { toast.style.display = 'none'; }, 250);
    }, 4000);
}

