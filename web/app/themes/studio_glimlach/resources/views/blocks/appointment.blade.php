@php
  // Shoot types aren't hand-maintained here — they're read straight from
  // the Price Overview (sg/prices) block, so a new package added there
  // shows up in the planner automatically.
  $shootTypes = array_map(function ($pkg) {
    return [
      'id'    => sanitize_title($pkg['name'] ?? ''),
      'label' => $pkg['name'] ?? '',
      'sub'   => $pkg['sub'] ?? '',
    ];
  }, \App\sg_get_price_packages());
@endphp
<div id="booking-modal-container">
  <div class="modal-overlay" id="booking-modal-overlay" style="display: none;">
    <div class="modal" id="booking-modal-content" onclick="event.stopPropagation()">
      <button class="modal-close" onclick="document.dispatchEvent(new CustomEvent('closeBookingModal'))">×</button>
      <div id="booking-app" data-shoot-types="{{ esc_attr(json_encode($shootTypes)) }}" data-success-msg="{{ esc_attr($attributes->successMessage ?? 'Je hoort binnen 24 uur van ons met een bevestiging.') }}">
        <!-- Handled by app.js -->
      </div>
    </div>
  </div>
</div>
<!-- Fallback or editor notice -->
@if(is_admin())
  <div style="padding: 20px; background: #f0f0f0; border: 1px dashed #ccc;">
    <p><strong>Appointment Modal Block</strong></p>
    <p>This block adds the "Plan je shoot" modal to the page. It is hidden on the front-end until triggered.</p>
  </div>
@endif
