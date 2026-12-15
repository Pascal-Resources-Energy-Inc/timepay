@if ($attachment)
  <div class="mta-receipt">
    <span class="mta-filename" title="{{ basename($attachment) }}">{{ basename($attachment) }}</span>
    <div class="mta-receipt-links">
      <a href="{{ url($attachment) }}" target="_blank" rel="noopener">
        <i class="ti-eye" aria-hidden="true"></i> View
      </a>
      <a href="{{ url($attachment) }}" download>
        <i class="ti-download" aria-hidden="true"></i> Download
      </a>
    </div>
  </div>
@else
  <span class="mta-muted">No receipt attached</span>
@endif
