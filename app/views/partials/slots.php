<?php
$slotToday = $slotToday ?? new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'));
$slotServiceId = $slotServiceId ?? (int) $service['id'];
$slotDate = $slotDate ?? $slotToday->format('Y-m-d');
$slotData = $slotData ?? lb_slots($db, $slotServiceId, $slotDate);
$slotSelection = $slotSelection ?? '';
$selectedDay = new DateTimeImmutable($slotDate, $slotToday->getTimezone());
$days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$monthLabel = $months[(int) $selectedDay->format('n')];
$dateLabel = $days[(int) $selectedDay->format('w')] . ', ' . $selectedDay->format('j') . ' ' . $monthLabel;
$quickDateStart = $selectedDay < $slotToday->modify('+4 days') ? $slotToday : $selectedDay;
$quickDateUrl = $scheduleUrl ?? static fn(string $date): string => '?' . http_build_query(['service_id' => $slotServiceId, 'tanggal_booking' => $date]);
$slotMessage = $slotData['message'] ?? $dateLabel . ' · WIB';
?>
<div class="field slot-date-field">
    <label for="tanggal_booking" class="form-label">Tanggal layanan</label>
    <p class="slot-month" data-slot-month><?= htmlspecialchars($monthLabel . ' ' . $selectedDay->format('Y')) ?></p>
    <div class="calendar-quick-dates" data-quick-dates role="group" aria-label="Pilihan tanggal terdekat">
        <?php for ($offset = 0; $offset < 4; $offset++): ?>
            <?php
            $day = $quickDateStart->modify('+' . $offset . ' days');
            $dayValue = $day->format('Y-m-d');
            $dayName = $days[(int) $day->format('w')];
            $dayMonth = $months[(int) $day->format('n')];
            $chipDate = $day->format('j') . ($dayMonth === $monthLabel ? '' : ' ' . substr($dayMonth, 0, 3));
            ?>
            <a class="date-chip<?= $dayValue === $slotDate ? ' is-selected' : '' ?>" href="<?= htmlspecialchars($quickDateUrl($dayValue)) ?>" data-date="<?= htmlspecialchars($dayValue) ?>"
                aria-label="<?= htmlspecialchars($dayName . ', ' . $day->format('j') . ' ' . $dayMonth) ?>" <?= $dayValue === $slotDate ? 'aria-current="date"' : '' ?>>
                <small><?= htmlspecialchars(substr($dayName, 0, 3)) ?></small>
                <strong><?= htmlspecialchars($chipDate) ?></strong>
            </a>
        <?php endfor; ?>
    </div>
    <?php if (isset($scheduleUrl)): ?>
        <details class="slot-custom-date">
            <summary aria-label="Pilih tanggal lain"><svg class="icon" aria-hidden="true"><use href="#i-calendar"/></svg></summary>
            <div class="slot-custom-date-fields">
                <input aria-label="Tanggal lain" class="form-control" id="tanggal_booking" name="tanggal_booking" type="date" min="<?= $slotToday->format('Y-m-d') ?>" value="<?= htmlspecialchars($slotDate) ?>" required>
                <noscript><button class="btn catalog-button" type="submit" formaction="detail.php" formnovalidate name="id" value="<?= $slotServiceId ?>">Lihat jam</button></noscript>
            </div>
        </details>
    <?php else: ?>
        <input class="form-control" id="tanggal_booking" name="tanggal_booking" type="date" min="<?= $slotToday->format('Y-m-d') ?>" value="<?= htmlspecialchars($slotDate) ?>" required>
    <?php endif; ?>
    <p class="field-error" data-error-for="tanggal_booking"><?= htmlspecialchars($errors['tanggal_booking'] ?? '') ?></p>
</div>
<fieldset class="slot-fieldset" data-slot-picker data-awaiting-date="false">
    <legend class="form-label">Jam mulai</legend>
    <p class="slot-legend" data-slot-message aria-live="polite"><?= htmlspecialchars($slotMessage) ?></p>
    <div class="slot-grid" data-slot-grid>
        <?php foreach ($slotData['slots'] ?? [] as $slot): ?>
            <label class="slot-option">
                <input type="radio" name="jam_mulai" value="<?= htmlspecialchars($slot['time']) ?>" <?= $slot['available'] ? 'required' : 'disabled' ?> <?= $slot['available'] && $slot['time'] === $slotSelection ? 'checked' : '' ?>>
                <span><?= htmlspecialchars(str_replace(':', '.', $slot['time'])) ?></span>
            </label>
        <?php endforeach; ?>
    </div>
    <ul class="slot-key" aria-label="Keterangan jadwal">
        <li><span class="slot-key-icon" aria-hidden="true"></span>Tersedia</li>
        <li><span class="slot-key-icon is-occupied" aria-hidden="true"></span>Tidak tersedia</li>
        <li><span class="slot-key-icon is-selected" aria-hidden="true"></span>Dipilih</li>
    </ul>
    <p class="field-error" data-error-for="jam_mulai"><?= htmlspecialchars($errors['jam_mulai'] ?? '') ?></p>
</fieldset>
