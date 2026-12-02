import './bootstrap';

const storageKey = 'elys-beauty-spa-appointments-v1';
const legacyStorageKey = 'annhien-spa-appointments-v1';
const customerStorageKey = 'elys-beauty-spa-customers-v1';
const canManageSpaData = document.querySelector('meta[name="can-manage-spa-data"]').content === '1';
const openingHour = 8;
const closingHour = 20;
const slotMinutes = 30;
const slotHeight = 36;
const grid = document.querySelector('#calendar-grid');
const weekLabel = document.querySelector('#week-label');
const modal = document.querySelector('#appointment-modal');
const form = document.querySelector('#appointment-form');
const dateInput = document.querySelector('#date-select');
const startSelect = document.querySelector('#start-select');
const endSelect = document.querySelector('#end-select');
const formError = document.querySelector('#form-error');
const deleteButton = document.querySelector('#delete-appointment');
const staffFilter = document.querySelector('#staff-filter');
const reportDate = document.querySelector('#report-date');
const appointmentsPage = document.querySelector('#appointments-page');
const customersPage = document.querySelector('#customers-page');
const customerModal = document.querySelector('#customer-modal');
const servicesPage = document.querySelector('#services-page');
const staffPage = document.querySelector('#staff-page');
const slotCount = ((closingHour - openingHour) * 60) / slotMinutes;
let displayedWeek = startOfWeek(new Date());
let editingId = null;
let appointments = [];
let customers = [];
let services = [];
let staffMembers = [];
let editingCustomerId = null;
let editingServiceId = null;
let editingStaffId = null;
let activeSelection = null;

function localDateKey(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function parseDate(value) {
    const [year, month, day] = value.split('-').map(Number);
    return new Date(year, month - 1, day);
}

function startOfWeek(date) {
    const monday = new Date(date.getFullYear(), date.getMonth(), date.getDate());
    const dayFromMonday = (monday.getDay() + 6) % 7;
    monday.setDate(monday.getDate() - dayFromMonday);
    return monday;
}

function addDays(date, days) {
    const result = new Date(date.getFullYear(), date.getMonth(), date.getDate());
    result.setDate(result.getDate() + days);
    return result;
}

function minutesFromTime(value) {
    const [hours, minutes] = value.split(':').map(Number);
    return hours * 60 + minutes;
}

function timeFromMinutes(minutes) {
    const hours = String(Math.floor(minutes / 60)).padStart(2, '0');
    const remainder = String(minutes % 60).padStart(2, '0');
    return `${hours}:${remainder}`;
}

function normalizedIdentity(value) {
    return String(value ?? '').trim().toLocaleLowerCase('vi-VN');
}

function apiRequest(url, method = 'GET', body) {
    const headers = {
        Accept: 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
    };
    if (body !== undefined) headers['Content-Type'] = 'application/json';

    return fetch(url, {
        method,
        headers,
        body: body === undefined ? undefined : JSON.stringify(body),
        credentials: 'same-origin',
    }).then(async (response) => {
        const result = response.status === 204 ? null : await response.json();
        if (!response.ok) {
            const validationError = Object.values(result?.errors ?? {}).flat()[0];
            throw new Error(validationError ?? result?.message ?? 'Không thể kết nối cơ sở dữ liệu.');
        }
        return result;
    });
}

function readLegacyArray(key) {
    const stored = localStorage.getItem(key);
    if (!stored) return [];
    const parsed = JSON.parse(stored);
    if (!Array.isArray(parsed)) throw new Error(`Dữ liệu cũ (${key}) không đúng định dạng.`);
    return parsed;
}

async function loadSharedData() {
    const legacyAppointmentData = localStorage.getItem(storageKey) ?? localStorage.getItem(legacyStorageKey);
    const legacyCustomerData = localStorage.getItem(customerStorageKey);
    if (canManageSpaData && (legacyAppointmentData || legacyCustomerData)) {
        const legacyAppointments = legacyAppointmentData
            ? readLegacyArray(localStorage.getItem(storageKey) ? storageKey : legacyStorageKey)
            : [];
        const legacyCustomers = legacyCustomerData ? readLegacyArray(customerStorageKey) : [];
        await apiRequest('/api/import-local', 'POST', {
            appointments: legacyAppointments,
            customers: legacyCustomers.filter((customer) => customer.name?.trim()),
        });
        localStorage.removeItem(storageKey);
        localStorage.removeItem(legacyStorageKey);
        localStorage.removeItem(customerStorageKey);
    }

    const data = await apiRequest('/api/data');
    appointments = data.appointments;
    customers = data.customers;
    services = data.services;
    staffMembers = data.staff;
    populateAppointmentOptions();
}

async function refreshSharedData() {
    const data = await apiRequest('/api/data');
    appointments = data.appointments;
    customers = data.customers;
    services = data.services;
    staffMembers = data.staff;
    populateAppointmentOptions();
}

function escapeXml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&apos;');
}

function createExcelWorkbook(rows) {
    const encoder = new TextEncoder();
    const entries = [
        {
            name: '[Content_Types].xml',
            content: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                + '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                + '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                + '<Default Extension="xml" ContentType="application/xml"/>'
                + '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                + '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                + '</Types>',
        },
        {
            name: '_rels/.rels',
            content: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                + '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                + '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                + '</Relationships>',
        },
        {
            name: 'xl/workbook.xml',
            content: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                + '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
                + 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                + '<sheets><sheet name="Lịch hẹn" sheetId="1" r:id="rId1"/></sheets></workbook>',
        },
        {
            name: 'xl/_rels/workbook.xml.rels',
            content: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                + '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                + '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                + '</Relationships>',
        },
        {
            name: 'xl/worksheets/sheet1.xml',
            content: `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>`
                + '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                + '<cols><col min="1" max="1" width="13" customWidth="1"/>'
                + '<col min="2" max="2" width="13" customWidth="1"/>'
                + '<col min="3" max="3" width="12" customWidth="1"/>'
                + '<col min="4" max="4" width="20" customWidth="1"/>'
                + '<col min="5" max="5" width="20" customWidth="1"/>'
                + '<col min="6" max="6" width="25" customWidth="1"/>'
                + '<col min="7" max="7" width="24" customWidth="1"/>'
                + '<col min="8" max="8" width="18" customWidth="1"/>'
                + '<col min="9" max="10" width="15" customWidth="1"/></cols>'
                + `<sheetData>${rows.map((row, rowIndex) => {
                    const cells = row.map((value, columnIndex) => {
                        const reference = `${String.fromCharCode(65 + columnIndex)}${rowIndex + 1}`;
                        const style = rowIndex === 0 ? ' s="1"' : rowIndex === 2 ? ' s="2"' : '';
                        return `<c r="${reference}" t="inlineStr"${style}><is><t xml:space="preserve">${escapeXml(value)}</t></is></c>`;
                    }).join('');
                    return `<row r="${rowIndex + 1}">${cells}</row>`;
                }).join('')}</sheetData></worksheet>`,
        },
        {
            name: 'xl/styles.xml',
            content: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                + '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                + '<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font>'
                + '<font><b/><sz val="16"/><name val="Calibri"/></font>'
                + '<font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
                + '<fills count="2"><fill><patternFill patternType="none"/></fill>'
                + '<fill><patternFill patternType="gray125"/></fill></fills>'
                + '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
                + '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                + '<cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
                + '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0"/>'
                + '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0"/></cellXfs>'
                + '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
        },
    ].map((entry) => ({ ...entry, nameBytes: encoder.encode(entry.name), data: encoder.encode(entry.content) }));
    const crcTable = new Uint32Array(256);
    for (let index = 0; index < crcTable.length; index += 1) {
        let value = index;
        for (let bit = 0; bit < 8; bit += 1) value = value & 1 ? 0xedb88320 ^ (value >>> 1) : value >>> 1;
        crcTable[index] = value >>> 0;
    }
    const crc32 = (data) => {
        let crc = 0xffffffff;
        data.forEach((byte) => { crc = crcTable[(crc ^ byte) & 0xff] ^ (crc >>> 8); });
        return (crc ^ 0xffffffff) >>> 0;
    };
    const localParts = [];
    const centralParts = [];
    let localOffset = 0;

    entries.forEach(({ nameBytes, data }) => {
        const checksum = crc32(data);
        const localHeader = new Uint8Array(30 + nameBytes.length);
        const localView = new DataView(localHeader.buffer);
        localView.setUint32(0, 0x04034b50, true);
        localView.setUint16(4, 20, true);
        localView.setUint16(6, 0x0800, true);
        localView.setUint16(8, 0, true);
        localView.setUint16(10, 0, true);
        localView.setUint16(12, 0x21, true);
        localView.setUint32(14, checksum, true);
        localView.setUint32(18, data.length, true);
        localView.setUint32(22, data.length, true);
        localView.setUint16(26, nameBytes.length, true);
        localHeader.set(nameBytes, 30);
        localParts.push(localHeader, data);

        const centralHeader = new Uint8Array(46 + nameBytes.length);
        const centralView = new DataView(centralHeader.buffer);
        centralView.setUint32(0, 0x02014b50, true);
        centralView.setUint16(4, 20, true);
        centralView.setUint16(6, 20, true);
        centralView.setUint16(8, 0x0800, true);
        centralView.setUint16(10, 0, true);
        centralView.setUint16(12, 0, true);
        centralView.setUint16(14, 0x21, true);
        centralView.setUint32(16, checksum, true);
        centralView.setUint32(20, data.length, true);
        centralView.setUint32(24, data.length, true);
        centralView.setUint16(28, nameBytes.length, true);
        centralView.setUint32(42, localOffset, true);
        centralHeader.set(nameBytes, 46);
        centralParts.push(centralHeader);
        localOffset += localHeader.length + data.length;
    });

    const centralSize = centralParts.reduce((size, part) => size + part.length, 0);
    const endRecord = new Uint8Array(22);
    const endView = new DataView(endRecord.buffer);
    endView.setUint32(0, 0x06054b50, true);
    endView.setUint16(8, entries.length, true);
    endView.setUint16(10, entries.length, true);
    endView.setUint32(12, centralSize, true);
    endView.setUint32(16, localOffset, true);

    return new Blob([...localParts, ...centralParts, endRecord], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    });
}

function formatWeekLabel(monday) {
    const sunday = addDays(monday, 6);
    const firstMonth = monday.toLocaleDateString('vi-VN', { month: 'long' });
    const lastMonth = sunday.toLocaleDateString('vi-VN', { month: 'long' });
    const year = sunday.getFullYear();

    if (monday.getMonth() === sunday.getMonth()) {
        return `${monday.getDate()} – ${sunday.getDate()} ${lastMonth}, ${year}`;
    }
    return `${monday.getDate()} ${firstMonth} – ${sunday.getDate()} ${lastMonth}, ${year}`;
}

function formatDayName(date) {
    return date.toLocaleDateString('vi-VN', { weekday: 'short' }).replace('.', '').toLocaleUpperCase('vi-VN');
}

function createElement(tag, className, text) {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (text !== undefined) element.textContent = text;
    return element;
}

function renderCalendar() {
    grid.textContent = '';
    weekLabel.textContent = formatWeekLabel(displayedWeek);
    renderCalendarLegend();

    const corner = createElement('div', 'calendar-corner');
    grid.append(corner);
    const days = Array.from({ length: 7 }, (_, index) => addDays(displayedWeek, index));
    const todayKey = localDateKey(new Date());

    days.forEach((date) => {
        const heading = createElement('div', `day-heading${localDateKey(date) === todayKey ? ' is-today' : ''}`);
        heading.append(
            createElement('span', '', formatDayName(date)),
            createElement('strong', '', String(date.getDate())),
        );
        grid.append(heading);
    });

    const timeColumn = createElement('div', 'time-column');
    for (let hour = openingHour; hour < closingHour; hour += 1) {
        const label = createElement('div', 'time-label');
        label.append(createElement('span', '', `${String(hour).padStart(2, '0')}:00`));
        timeColumn.append(label);
    }
    grid.append(timeColumn);

    const visibleStaff = staffFilter.value;
    days.forEach((date) => {
        const dateKey = localDateKey(date);
        const lane = createElement('div', `day-lane${dateKey === todayKey ? ' is-today' : ''}`);
        lane.dataset.date = dateKey;
        const dayAppointments = appointments.filter((appointment) =>
            appointment.date === dateKey && (visibleStaff === 'all' || appointment.staff === visibleStaff),
        );

        for (let index = 0; index < slotCount; index += 1) {
            const slot = createElement('div', 'time-slot');
            slot.dataset.start = timeFromMinutes(openingHour * 60 + index * slotMinutes);
            const slotStart = openingHour * 60 + index * slotMinutes;
            const slotEnd = slotStart + slotMinutes;
            const bookings = appointments.filter((appointment) =>
                appointment.date === dateKey
                && minutesFromTime(appointment.start) < slotEnd
                && minutesFromTime(appointment.end) > slotStart,
            ).length;
            if (bookings > 0) {
                const capacity = createElement('span', `slot-capacity${bookings >= 10 ? ' is-full' : ''}`, `${bookings}/10`);
                capacity.title = `${bookings} / 10 lịch trong khung ${slot.dataset.start}`;
                slot.append(capacity);
            }
            lane.append(slot);
        }

        lane.addEventListener('pointerdown', (event) => {
            if (event.button !== 0 || event.target.closest('.appointment-event')) return;
            event.preventDefault();
            activeSelection = { lane, date: dateKey, startY: event.clientY, endY: event.clientY };
        });
        renderAppointments(lane, dayAppointments);
        if (dateKey === todayKey) renderCurrentTime(lane);
        grid.append(lane);
    });

    updateSummary();
}

function selectedSlotRange(firstOffset, secondOffset) {
    const firstSlot = Math.min(slotCount - 1, Math.floor(Math.min(firstOffset, secondOffset) / slotHeight));
    const lastSlot = Math.max(firstSlot + 1, Math.min(slotCount, Math.ceil(Math.max(firstOffset, secondOffset) / slotHeight)));

    return { firstSlot, lastSlot };
}

function updateSelectionPreview() {
    if (!activeSelection) return;
    const laneRect = activeSelection.lane.getBoundingClientRect();
    const startOffset = Math.max(0, Math.min(laneRect.height, activeSelection.startY - laneRect.top));
    const endOffset = Math.max(0, Math.min(laneRect.height, activeSelection.endY - laneRect.top));
    const { firstSlot, lastSlot } = selectedSlotRange(startOffset, endOffset);
    let preview = activeSelection.lane.querySelector('.selection-preview');
    if (!preview) {
        preview = createElement('div', 'selection-preview');
        activeSelection.lane.append(preview);
    }
    preview.style.top = `${firstSlot * slotHeight + 2}px`;
    preview.style.height = `${Math.max(slotHeight - 4, (lastSlot - firstSlot) * slotHeight - 4)}px`;
    preview.textContent = `${timeFromMinutes(openingHour * 60 + firstSlot * slotMinutes)} – ${timeFromMinutes(openingHour * 60 + lastSlot * slotMinutes)}`;
}

function finishSelection(event) {
    if (!activeSelection) return;
    activeSelection.endY = event.clientY;
    const selection = activeSelection;
    const moved = Math.abs(selection.endY - selection.startY) > 5;
    const rect = selection.lane.getBoundingClientRect();
    const startOffset = Math.max(0, Math.min(rect.height, selection.startY - rect.top));
    const endOffset = Math.max(0, Math.min(rect.height, selection.endY - rect.top));
    const { firstSlot, lastSlot } = selectedSlotRange(startOffset, endOffset);
    selection.lane.querySelector('.selection-preview')?.remove();
    activeSelection = null;

    const start = moved
        ? timeFromMinutes(openingHour * 60 + firstSlot * slotMinutes)
        : timeFromMinutes(openingHour * 60 + Math.floor(startOffset / slotHeight) * slotMinutes);
    const end = moved
        ? timeFromMinutes(openingHour * 60 + lastSlot * slotMinutes)
        : timeFromMinutes(Math.min(minutesFromTime(start) + 60, closingHour * 60));
    openModal({ date: selection.date, start, end });
}

function renderAppointments(lane, dayAppointments) {
    const sorted = [...dayAppointments].sort((first, second) =>
        first.start.localeCompare(second.start) || first.end.localeCompare(second.end),
    );
    const groups = [];
    sorted.forEach((appointment) => {
        const start = minutesFromTime(appointment.start);
        const end = minutesFromTime(appointment.end);
        const group = groups[groups.length - 1];
        if (!group || start >= group.end) {
            groups.push({ end, appointments: [appointment] });
        } else {
            group.end = Math.max(group.end, end);
            group.appointments.push(appointment);
        }
    });

    groups.forEach((group) => {
        const columns = [];
        const placements = group.appointments.map((appointment) => {
            const start = minutesFromTime(appointment.start);
            const end = minutesFromTime(appointment.end);
            let column = columns.findIndex((columnEnd) => columnEnd <= start);
            if (column < 0) column = columns.length;
            columns[column] = end;
            return { appointment, column, start, end };
        });
        const columnCount = Math.min(10, Math.max(2, columns.length + 1));

        placements.forEach(({ appointment, column, start, end }) => {
            const staff = staffMembers.find((member) => member.id === appointment.staff);
            const staffName = staff?.name ?? appointment.staffName ?? appointment.staff;
            const event = createElement('button', 'appointment-event');
            event.type = 'button';
            const staffColor = staff?.color ?? appointment.staffColor ?? '#686570';
            event.style.color = staffColor;
            event.style.backgroundColor = `${staffColor}22`;
            event.style.borderLeftColor = staffColor;
            event.style.top = `${((start - openingHour * 60) / slotMinutes) * slotHeight + 3}px`;
            event.style.height = `${Math.max(slotHeight - 5, ((end - start) / slotMinutes) * slotHeight - 6)}px`;
            event.style.left = `calc(${(column * 100) / columnCount}% + 3px)`;
            event.style.width = `calc(${100 / columnCount}% - 6px)`;
            const serviceName = appointment.serviceName ?? services.find((service) => service.id === appointment.service)?.name ?? appointment.service;
            event.setAttribute('aria-label', `${appointment.start} đến ${appointment.end}, ${serviceName}, ${appointment.customer || 'Chưa có tên khách'}, ${staffName}`);

            const time = createElement('span', 'event-time', `${appointment.start} – ${appointment.end}`);
            const service = createElement('span', 'event-service', serviceName);
            const details = [appointment.customer || 'Khách chưa ghi tên'];
            if (appointment.room) details.push(`Phòng ${appointment.room}`);
            details.push(staffName);
            const detail = createElement('span', 'event-detail', details.join(' · '));
            event.append(time, service, detail);
            event.addEventListener('click', (clickEvent) => {
                clickEvent.stopPropagation();
                openModal(appointment);
            });
            lane.append(event);
        });
    });
}

function renderCurrentTime(lane) {
    const now = new Date();
    const minutes = now.getHours() * 60 + now.getMinutes();
    if (minutes < openingHour * 60 || minutes > closingHour * 60) return;
    const marker = createElement('div', 'current-time-line');
    marker.style.top = `${((minutes - openingHour * 60) / slotMinutes) * slotHeight}px`;
    lane.append(marker);
}

function updateSummary() {
    const today = localDateKey(new Date());
    const todayAppointments = appointments.filter((appointment) => appointment.date === today);
    const occupied = new Set();
    todayAppointments.forEach((appointment) => {
        const firstSlot = Math.floor((minutesFromTime(appointment.start) - openingHour * 60) / slotMinutes);
        const lastSlot = Math.ceil((minutesFromTime(appointment.end) - openingHour * 60) / slotMinutes);
        for (let slot = firstSlot; slot < lastSlot; slot += 1) occupied.add(slot);
    });
    document.querySelector('#today-count').innerHTML = `${todayAppointments.length} <small>lịch hẹn</small>`;
    document.querySelector('#free-count').innerHTML = `${Math.max(0, slotCount - occupied.size)} <small>khung giờ</small>`;
    document.querySelector('#active-staff-count').innerHTML = `${staffMembers.filter((staff) => staff.isActive).length} <small>nhân viên</small>`;
}

function renderCalendarLegend() {
    const legend = document.querySelector('.calendar-legend');
    const hint = legend.querySelector('.legend-hint');
    legend.replaceChildren(createElement('span', 'legend-title', 'NHÂN VIÊN'));
    staffMembers.filter((staff) => staff.isActive).forEach((staff) => {
        const entry = createElement('span');
        const dot = createElement('i', 'legend-dot');
        dot.style.backgroundColor = staff.color;
        entry.append(dot, document.createTextNode(staff.name));
        legend.append(entry);
    });
    legend.append(hint);
}

function populateAppointmentOptions() {
    const selectedStaff = staffFilter.value;
    const selectedService = document.querySelector('#service-select').value;
    const selectedFormStaff = document.querySelector('#staff-select').value;
    staffFilter.replaceChildren(new Option('Tất cả nhân viên', 'all'));
    staffMembers.filter((staff) => staff.isActive).forEach((staff) => {
        staffFilter.add(new Option(staff.name, staff.id));
    });
    if ([...staffFilter.options].some((option) => option.value === selectedStaff)) staffFilter.value = selectedStaff;

    const serviceSelect = document.querySelector('#service-select');
    const activeServices = services.filter((service) => service.isActive);
    serviceSelect.replaceChildren(
        new Option(activeServices.length ? 'Chọn dịch vụ' : 'Chưa có dịch vụ khả dụng', ''),
        ...activeServices.map((service) => new Option(service.name, service.id)),
    );
    if ([...serviceSelect.options].some((option) => option.value === selectedService)) serviceSelect.value = selectedService;

    const formStaffSelect = document.querySelector('#staff-select');
    formStaffSelect.replaceChildren(...staffMembers.filter((staff) => staff.isActive)
        .map((staff) => new Option(staff.name, staff.id)));
    if ([...formStaffSelect.options].some((option) => option.value === selectedFormStaff)) formStaffSelect.value = selectedFormStaff;
}

function formatDate(value) {
    if (!value) return '—';
    const [year, month, day] = value.split('-');
    return `${day}/${month}/${year}`;
}

function renderCustomers() {
    const list = document.querySelector('#customer-list');
    const searchTerm = normalizedIdentity(document.querySelector('#customer-search').value);
    const visibleCustomers = [...customers]
        .filter((customer) => !searchTerm
            || normalizedIdentity(customer.name).includes(searchTerm)
            || normalizedIdentity(customer.folio).includes(searchTerm))
        .sort((first, second) => first.name.localeCompare(second.name, 'vi'));

    list.textContent = '';
    document.querySelector('#customer-count').textContent = `${visibleCustomers.length} khách hàng`;
    if (visibleCustomers.length === 0) {
        const empty = createElement('div', 'customer-empty');
        empty.append(
            createElement('strong', '', searchTerm ? 'Không tìm thấy khách hàng' : 'Chưa có khách hàng'),
            createElement('p', '', searchTerm ? 'Thử tìm theo tên hoặc số folio khác.' : 'Thêm khách hàng hoặc tạo lịch hẹn để bắt đầu lưu hồ sơ.'),
        );
        list.append(empty);
        return;
    }

    visibleCustomers.forEach((customer) => {
        const record = createElement('article', 'customer-card');
        const heading = createElement('div', 'customer-card-heading');
        const title = document.createElement('div');
        title.append(
            createElement('h2', '', customer.name || 'Khách chưa ghi tên'),
            createElement('span', 'customer-folio', `Folio: ${customer.folio || '—'}`),
        );
        const editButton = createElement('button', 'customer-edit-button', 'Sửa thông tin');
        editButton.type = 'button';
        editButton.addEventListener('click', () => openCustomerModal(customer));
        heading.append(title);
        if (canManageSpaData) heading.append(editButton);

        const dates = createElement('div', 'customer-dates');
        dates.append(
            createElement('span', '', `Ngày khách in: ${formatDate(customer.checkIn)}`),
            createElement('span', '', `Ngày khách out: ${formatDate(customer.checkOut)}`),
        );
        const history = appointments
            .filter((appointment) => appointment.customerId === customer.id)
            .sort((first, second) => first.date.localeCompare(second.date) || first.start.localeCompare(second.start));
        const historyHeading = createElement('h3', 'customer-history-heading', `Lịch sử dịch vụ (${history.length})`);
        const historyList = createElement('div', 'customer-history');
        if (history.length === 0) {
            historyList.append(createElement('p', 'customer-no-history', 'Chưa có lịch sử dịch vụ.'));
        } else {
            history.forEach((appointment) => {
                const item = createElement('div', 'customer-history-item');
                const time = createElement('time', 'customer-service-time', `${formatDate(appointment.date)} · ${appointment.start}–${appointment.end}`);
                const details = createElement('div', 'customer-service-details');
                details.append(
                    createElement('strong', '', appointment.serviceName ?? appointment.service),
                    createElement('span', '', `${appointment.staffName ?? staffMembers.find((staff) => staff.id === appointment.staff)?.name ?? appointment.staff}${appointment.room ? ` · Phòng ${appointment.room}` : ''}`),
                );
                item.append(time, details);
                historyList.append(item);
            });
        }
        record.append(heading, dates, historyHeading, historyList);
        list.append(record);
    });
}

function renderManagementTables() {
    const serviceRows = document.querySelector('#services-table');
    serviceRows.textContent = '';
    services.forEach((service) => {
        const row = document.createElement('tr');
        row.append(
            createElement('td', '', service.name),
            createElement('td', '', `${service.durationMinutes} phút`),
            createElement('td', '', service.isActive ? 'Đang hoạt động' : 'Đã ẩn'),
        );
        if (canManageSpaData) {
            const actions = createElement('td', 'management-actions');
            const edit = createElement('button', 'customer-edit-button', 'Sửa');
            edit.type = 'button';
            edit.addEventListener('click', () => editService(service));
            const toggle = createElement('button', 'customer-edit-button', service.isActive ? 'Ẩn' : 'Kích hoạt');
            toggle.type = 'button';
            toggle.addEventListener('click', async () => {
                try {
                    await saveService({ ...service, isActive: !service.isActive });
                } catch (error) {
                    document.querySelector('#service-error').textContent = error.message;
                }
            });
            actions.append(edit, toggle);
            row.append(actions);
        }
        serviceRows.append(row);
    });

    const staffRows = document.querySelector('#staff-table');
    staffRows.textContent = '';
    staffMembers.forEach((staff) => {
        const row = document.createElement('tr');
        const name = createElement('td');
        const swatch = createElement('i', 'staff-color-swatch');
        swatch.style.backgroundColor = staff.color;
        name.append(swatch, document.createTextNode(staff.name));
        row.append(name, createElement('td', '', staff.color), createElement('td', '', staff.isActive ? 'Đang hoạt động' : 'Đã ẩn'));
        if (canManageSpaData) {
            const actions = createElement('td', 'management-actions');
            const edit = createElement('button', 'customer-edit-button', 'Sửa');
            edit.type = 'button';
            edit.addEventListener('click', () => editStaff(staff));
            const toggle = createElement('button', 'customer-edit-button', staff.isActive ? 'Ẩn' : 'Kích hoạt');
            toggle.type = 'button';
            toggle.addEventListener('click', async () => {
                try {
                    await saveStaff({ ...staff, isActive: !staff.isActive });
                } catch (error) {
                    document.querySelector('#staff-error').textContent = error.message;
                }
            });
            actions.append(edit, toggle);
            row.append(actions);
        }
        staffRows.append(row);
    });
}

function showPage(page) {
    const pages = {
        appointments: { element: appointmentsPage, title: 'Lịch hẹn' },
        customers: { element: customersPage, title: 'Khách hàng' },
        services: { element: servicesPage, title: 'Dịch vụ' },
        staff: { element: staffPage, title: 'Nhân viên' },
    };
    const currentPage = pages[page] && (canManageSpaData || page === 'appointments') ? page : 'appointments';
    const activePage = pages[currentPage];
    Object.entries(pages).forEach(([name, item]) => {
        item.element.hidden = name !== currentPage;
        const link = document.querySelector(`#${name}-nav`);
        link.classList.toggle('active', name === currentPage);
        link.querySelector('.nav-indicator').hidden = name !== currentPage;
    });
    document.querySelector('#breadcrumb-title').textContent = activePage.title;
    document.title = `${activePage.title} · Elys Beauty & Spa`;
    if (currentPage === 'customers') renderCustomers();
    if (currentPage === 'services' || currentPage === 'staff') renderManagementTables();
}

function resetServiceForm() {
    editingServiceId = null;
    document.querySelector('#service-form').reset();
    document.querySelector('#service-duration').value = '60';
    document.querySelector('#service-active').checked = true;
    document.querySelector('#service-error').textContent = '';
    document.querySelector('#save-service').innerHTML = '<span class="plus-icon">＋</span> Thêm dịch vụ';
    document.querySelector('#cancel-service-edit').hidden = true;
}

function editService(service) {
    editingServiceId = service.id;
    document.querySelector('#service-name').value = service.name;
    document.querySelector('#service-duration').value = service.durationMinutes;
    document.querySelector('#service-active').checked = service.isActive;
    document.querySelector('#service-error').textContent = '';
    document.querySelector('#save-service').innerHTML = '<span class="plus-icon">✓</span> Cập nhật dịch vụ';
    document.querySelector('#cancel-service-edit').hidden = false;
}

async function saveService(service) {
    const editing = service.id !== undefined;
    await apiRequest(editing ? `/api/services/${service.id}` : '/api/services', editing ? 'PUT' : 'POST', {
        name: service.name,
        duration_minutes: service.durationMinutes,
        is_active: service.isActive,
    });
    await refreshSharedData();
    renderCalendar();
    renderManagementTables();
}

async function onServiceFormSubmit(event) {
    event.preventDefault();
    const error = document.querySelector('#service-error');
    error.textContent = '';
    try {
        await saveService({
            ...(editingServiceId ? { id: editingServiceId } : {}),
            name: document.querySelector('#service-name').value.trim(),
            durationMinutes: Number(document.querySelector('#service-duration').value),
            isActive: document.querySelector('#service-active').checked,
        });
        resetServiceForm();
    } catch (requestError) {
        error.textContent = requestError.message;
    }
}

function resetStaffForm() {
    editingStaffId = null;
    document.querySelector('#staff-form').reset();
    document.querySelector('#staff-color').value = '#9a7abe';
    document.querySelector('#staff-active').checked = true;
    document.querySelector('#staff-error').textContent = '';
    document.querySelector('#save-staff').innerHTML = '<span class="plus-icon">＋</span> Thêm nhân viên';
    document.querySelector('#cancel-staff-edit').hidden = true;
}

function editStaff(staff) {
    editingStaffId = staff.id;
    document.querySelector('#staff-name').value = staff.name;
    document.querySelector('#staff-color').value = staff.color;
    document.querySelector('#staff-active').checked = staff.isActive;
    document.querySelector('#staff-error').textContent = '';
    document.querySelector('#save-staff').innerHTML = '<span class="plus-icon">✓</span> Cập nhật nhân viên';
    document.querySelector('#cancel-staff-edit').hidden = false;
}

async function saveStaff(staff) {
    const editing = staff.id !== undefined;
    await apiRequest(editing ? `/api/staff/${staff.id}` : '/api/staff', editing ? 'PUT' : 'POST', {
        name: staff.name,
        color: staff.color,
        is_active: staff.isActive,
    });
    await refreshSharedData();
    renderCalendar();
    renderManagementTables();
}

async function onStaffFormSubmit(event) {
    event.preventDefault();
    const error = document.querySelector('#staff-error');
    error.textContent = '';
    try {
        await saveStaff({
            ...(editingStaffId ? { id: editingStaffId } : {}),
            name: document.querySelector('#staff-name').value.trim(),
            color: document.querySelector('#staff-color').value,
            isActive: document.querySelector('#staff-active').checked,
        });
        resetStaffForm();
    } catch (requestError) {
        error.textContent = requestError.message;
    }
}

function openCustomerModal(customer = {}) {
    editingCustomerId = customer.id ?? null;
    const customerForm = document.querySelector('#customer-form');
    customerForm.reset();
    document.querySelector('#customer-form-error').textContent = '';
    document.querySelector('#customer-modal-title').textContent = editingCustomerId ? 'Cập nhật khách hàng' : 'Thêm khách hàng';
    customerForm.querySelector('button[type="submit"]').innerHTML = `<span class="plus-icon">${editingCustomerId ? '✓' : '＋'}</span> ${editingCustomerId ? 'Cập nhật khách hàng' : 'Lưu khách hàng'}`;
    document.querySelector('#customer-folio').value = customer.folio ?? '';
    document.querySelector('#customer-record-name').value = customer.name ?? '';
    document.querySelector('#customer-check-in').value = customer.checkIn ?? '';
    document.querySelector('#customer-check-out').value = customer.checkOut ?? '';
    customerModal.hidden = false;
    document.querySelector('#customer-folio').focus();
}

function closeCustomerModal() {
    customerModal.hidden = true;
    editingCustomerId = null;
}

async function onCustomerFormSubmit(event) {
    event.preventDefault();
    const error = document.querySelector('#customer-form-error');
    error.textContent = '';
    const customer = {
        folio: document.querySelector('#customer-folio').value.trim(),
        name: document.querySelector('#customer-record-name').value.trim(),
        checkIn: document.querySelector('#customer-check-in').value,
        checkOut: document.querySelector('#customer-check-out').value,
    };
    try {
        await apiRequest(
            editingCustomerId ? `/api/customers/${editingCustomerId}` : '/api/customers',
            editingCustomerId ? 'PUT' : 'POST',
            customer,
        );
        await refreshSharedData();
        closeCustomerModal();
        renderCustomers();
    } catch (requestError) {
        error.textContent = requestError.message;
    }
}

function exportDailyReport() {
    const date = reportDate.value;
    if (!date) {
        reportDate.focus();
        return;
    }

    const dailyAppointments = appointments
        .filter((appointment) => appointment.date === date)
        .sort((first, second) =>
            first.start.localeCompare(second.start)
            || first.end.localeCompare(second.end)
            || first.staff.localeCompare(second.staff, 'vi'),
        );
    const rows = [
        [`BÁO CÁO LỊCH HẸN NGÀY ${date.split('-').reverse().join('/')}`],
        [`Tổng số lịch hẹn: ${dailyAppointments.length}`],
        ['Giờ bắt đầu', 'Giờ kết thúc', 'Số folio', 'Số phòng', 'Nhân viên', 'Tên khách hàng', 'Dịch vụ', 'Mã voucher', 'Ngày khách in', 'Ngày khách out'],
        ...dailyAppointments.map((appointment) => [
            appointment.start,
            appointment.end,
            appointment.folio ?? '',
            appointment.room ?? '',
            staffMembers.find((staff) => staff.id === appointment.staff)?.name ?? appointment.staffName ?? appointment.staff,
            appointment.customer || 'Chưa có tên khách',
            appointment.serviceName ?? services.find((service) => service.id === appointment.service)?.name ?? appointment.service,
            appointment.voucher ?? '',
            appointment.checkIn ?? '',
            appointment.checkOut ?? '',
        ]),
    ];
    const workbook = createExcelWorkbook(rows);
    const downloadUrl = URL.createObjectURL(workbook);
    const link = document.createElement('a');
    link.href = downloadUrl;
    link.download = `bao-cao-lich-hen-${date}.xlsx`;
    document.body.append(link);
    link.click();
    link.remove();
    window.setTimeout(() => URL.revokeObjectURL(downloadUrl), 1000);
}

function populateTimeOptions() {
    const options = [];
    for (let minutes = openingHour * 60; minutes <= closingHour * 60; minutes += slotMinutes) {
        const value = timeFromMinutes(minutes);
        options.push(`<option value="${value}">${value}</option>`);
    }
    startSelect.innerHTML = options.slice(0, -1).join('');
    endSelect.innerHTML = options.join('');
}

function openModal(appointment = {}) {
    editingId = appointment.id ?? null;
    const readOnly = Boolean(editingId && !canManageSpaData);
    form.reset();
    formError.textContent = '';
    document.querySelector('#modal-title').textContent = editingId
        ? (readOnly ? 'Chi tiết lịch hẹn' : 'Cập nhật lịch hẹn')
        : 'Tạo lịch hẹn';
    const submitButton = form.querySelector('button[type="submit"]');
    submitButton.innerHTML = `<span class="plus-icon">${editingId ? '✓' : '＋'}</span> ${editingId ? 'Cập nhật lịch' : 'Lưu lịch hẹn'}`;
    submitButton.hidden = readOnly;
    form.querySelectorAll('input, select').forEach((field) => {
        field.disabled = readOnly;
    });
    deleteButton.hidden = !editingId || readOnly;
    dateInput.value = appointment.date ?? localDateKey(displayedWeek);
    startSelect.value = appointment.start ?? '09:00';
    endSelect.value = appointment.end ?? timeFromMinutes(Math.min(minutesFromTime(startSelect.value) + 60, closingHour * 60));
    document.querySelector('#folio-number').value = appointment.folio ?? '';
    document.querySelector('#room-number').value = appointment.room ?? '';
    document.querySelector('#customer-name').value = appointment.customer ?? '';
    document.querySelector('#service-select').value = appointment.service ?? services.find((service) => service.isActive)?.id ?? '';
    document.querySelector('#staff-select').value = appointment.staff ?? staffMembers.find((staff) => staff.isActive)?.id ?? '';
    document.querySelector('#voucher-code').value = appointment.voucher ?? '';
    document.querySelector('#check-in-date').value = appointment.checkIn ?? '';
    document.querySelector('#check-out-date').value = appointment.checkOut ?? '';
    modal.hidden = false;
    document.querySelector('#room-number').focus();
}

function closeModal() {
    modal.hidden = true;
    editingId = null;
}

function hasConflict(candidate) {
    const candidateStart = minutesFromTime(candidate.start);
    const candidateEnd = minutesFromTime(candidate.end);
    return appointments.some((appointment) => {
        if (appointment.id === editingId || appointment.date !== candidate.date || appointment.staff !== candidate.staff) return false;
        return candidateStart < minutesFromTime(appointment.end) && candidateEnd > minutesFromTime(appointment.start);
    });
}

function hasCapacity(candidate) {
    const start = minutesFromTime(candidate.start);
    const end = minutesFromTime(candidate.end);
    for (let slotStart = Math.floor(start / slotMinutes) * slotMinutes; slotStart < end; slotStart += slotMinutes) {
        const slotEnd = slotStart + slotMinutes;
        const bookingCount = appointments.filter((appointment) => {
            if (appointment.id === editingId || appointment.date !== candidate.date) return false;
            return minutesFromTime(appointment.start) < slotEnd && minutesFromTime(appointment.end) > slotStart;
        }).length;
        if (bookingCount >= 10) return false;
    }
    return true;
}

async function onFormSubmit(event) {
    event.preventDefault();
    if (editingId && !canManageSpaData) return;
    formError.textContent = '';
    const start = startSelect.value;
    const end = endSelect.value;
    if (minutesFromTime(end) <= minutesFromTime(start)) {
        formError.textContent = 'Giờ kết thúc cần sau giờ bắt đầu.';
        return;
    }

    const appointment = {
        customerId: appointments.find((item) => item.id === editingId)?.customerId,
        date: dateInput.value,
        start,
        end,
        service: document.querySelector('#service-select').value,
        staff: document.querySelector('#staff-select').value,
        folio: document.querySelector('#folio-number').value.trim(),
        room: document.querySelector('#room-number').value.trim(),
        customer: document.querySelector('#customer-name').value.trim(),
        voucher: document.querySelector('#voucher-code').value.trim(),
        checkIn: document.querySelector('#check-in-date').value,
        checkOut: document.querySelector('#check-out-date').value,
    };
    if (hasConflict(appointment)) {
        formError.textContent = 'Người thực hiện đã có lịch trong khung giờ này.';
        return;
    }
    if (!hasCapacity(appointment)) {
        formError.textContent = 'Khung giờ đã đủ 10 lịch hẹn. Vui lòng chọn giờ khác.';
        return;
    }

    try {
        await apiRequest(
            editingId ? `/api/appointments/${editingId}` : '/api/appointments',
            editingId ? 'PUT' : 'POST',
            appointment,
        );
        await refreshSharedData();
        displayedWeek = startOfWeek(parseDate(appointment.date));
        closeModal();
        renderCalendar();
    } catch (requestError) {
        formError.textContent = requestError.message;
    }
}

populateTimeOptions();
reportDate.value = localDateKey(new Date());
if (!canManageSpaData) {
    ['customers-nav', 'services-nav', 'staff-nav', 'new-customer'].forEach((id) => {
        document.querySelector(`#${id}`).hidden = true;
    });
    document.querySelectorAll('.management-form').forEach((formElement) => {
        formElement.hidden = true;
    });
}

document.querySelector('#new-appointment').addEventListener('click', () => openModal({
    date: localDateKey(new Date()),
    start: timeFromMinutes(Math.min(
        closingHour * 60 - slotMinutes,
        Math.max(openingHour * 60, Math.ceil((new Date().getHours() * 60 + new Date().getMinutes()) / slotMinutes) * slotMinutes),
    )),
}));
document.querySelector('#previous-week').addEventListener('click', () => {
    displayedWeek = addDays(displayedWeek, -7);
    renderCalendar();
});
document.querySelector('#next-week').addEventListener('click', () => {
    displayedWeek = addDays(displayedWeek, 7);
    renderCalendar();
});
document.querySelector('#today-button').addEventListener('click', () => {
    displayedWeek = startOfWeek(new Date());
    renderCalendar();
});
staffFilter.addEventListener('change', renderCalendar);
document.querySelector('#export-report').addEventListener('click', exportDailyReport);
document.querySelector('#appointments-nav').addEventListener('click', (event) => {
    event.preventDefault();
    history.replaceState(null, '', '#appointments');
    showPage('appointments');
});
[
    ['customers', 'customers-nav'],
    ['services', 'services-nav'],
    ['staff', 'staff-nav'],
].forEach(([page, id]) => {
    document.querySelector(`#${id}`).addEventListener('click', (event) => {
        event.preventDefault();
        history.replaceState(null, '', `#${page}`);
        showPage(page);
    });
});
document.querySelector('#new-customer').addEventListener('click', () => openCustomerModal());
document.querySelector('#customer-search').addEventListener('input', renderCustomers);
document.querySelector('#customer-form').addEventListener('submit', onCustomerFormSubmit);
document.querySelector('#service-form').addEventListener('submit', onServiceFormSubmit);
document.querySelector('#staff-form').addEventListener('submit', onStaffFormSubmit);
document.querySelector('#cancel-service-edit').addEventListener('click', resetServiceForm);
document.querySelector('#cancel-staff-edit').addEventListener('click', resetStaffForm);
document.querySelector('#close-customer-modal').addEventListener('click', closeCustomerModal);
document.querySelector('#cancel-customer-modal').addEventListener('click', closeCustomerModal);
customerModal.addEventListener('click', (event) => {
    if (event.target === customerModal) closeCustomerModal();
});
window.addEventListener('pointermove', (event) => {
    if (!activeSelection) return;
    activeSelection.endY = event.clientY;
    updateSelectionPreview();
});
window.addEventListener('pointerup', finishSelection);
window.addEventListener('pointercancel', finishSelection);
document.querySelector('#close-modal').addEventListener('click', closeModal);
document.querySelector('#cancel-modal').addEventListener('click', closeModal);
modal.addEventListener('click', (event) => {
    if (event.target === modal) closeModal();
});
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !modal.hidden) closeModal();
    if (event.key === 'Escape' && !customerModal.hidden) closeCustomerModal();
});
form.addEventListener('submit', onFormSubmit);
startSelect.addEventListener('change', () => {
    const earliestEnd = minutesFromTime(startSelect.value) + slotMinutes;
    if (minutesFromTime(endSelect.value) < earliestEnd) {
        endSelect.value = timeFromMinutes(Math.min(earliestEnd, closingHour * 60));
    }
});
deleteButton.addEventListener('click', () => {
    if (!editingId || !canManageSpaData) return;
    apiRequest(`/api/appointments/${editingId}`, 'DELETE')
        .then(async () => {
            await refreshSharedData();
            closeModal();
            renderCalendar();
        })
        .catch((error) => { formError.textContent = error.message; });
});

async function initialize() {
    try {
        await loadSharedData();
        renderCalendar();
        renderManagementTables();
        showPage(location.hash.slice(1) || 'appointments');
    } catch (error) {
        console.error('Không thể tải dữ liệu từ cơ sở dữ liệu.', error);
        document.querySelector('.data-note').textContent = `Không thể tải dữ liệu từ máy chủ: ${error.message}`;
    }
}

window.addEventListener('focus', () => {
    if (modal.hidden && customerModal.hidden) {
        refreshSharedData()
            .then(() => {
                renderCalendar();
                renderCustomers();
                renderManagementTables();
            })
            .catch((error) => console.error('Không thể đồng bộ dữ liệu từ cơ sở dữ liệu.', error));
    }
});

window.setInterval(() => {
    if (modal.hidden && customerModal.hidden) {
        refreshSharedData()
            .then(() => {
                renderCalendar();
                renderCustomers();
                renderManagementTables();
            })
            .catch((error) => console.error('Không thể đồng bộ dữ liệu từ cơ sở dữ liệu.', error));
    }
}, 30000);

initialize();
