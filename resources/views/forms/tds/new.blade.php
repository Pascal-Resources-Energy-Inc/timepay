<style>
.select2-container--open {
    z-index: 9999 !important;
}
.select2-dropdown {
    z-index: 9999 !important;
}
.select2-container--default .select2-selection--single {
    height: calc(1.5em + .75rem + 2px);
    padding: .375rem .75rem;
    font-size: 1rem;
    border: 1px solid #ced4da;
    border-radius: .25rem;a
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 1.5;
    color: #495057;
    padding-left: 0;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: calc(1.5em + .75rem + 2px);
}

</style>

<div class="modal fade" id="registerDealer" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content border-0">
      <form action="{{ route('tds.store') }}" method="POST" id="dealerForm" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="latitude" id="hidden_latitude" value="{{ old('latitude') }}">
        <input type="hidden" name="longitude" id="hidden_longitude" value="{{ old('longitude') }}">
        <input type="hidden" id="old_location_region" value="{{ old('location_region') }}">
        <input type="hidden" id="old_location_province" value="{{ old('location_province') }}">
        <input type="hidden" id="old_location_city" value="{{ old('location_city') }}">
        <input type="hidden" id="old_location_barangay" value="{{ old('location_barangay') }}">
        
        <div class="modal-header text-black">
          <h5 class="modal-title">Register New Dealer</h5>
          <button type="button" class="btn-close btn-danger" data-dismiss="modal">
            <span>&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <h5 class="mb-3 text-primary">General Details</h5>
          
          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label>Date of Registration <span class="text-danger">*</span></label>
                <input type="date" class="form-control" 
                       name="date_registered" 
                       value="{{ old('date_registered', date('Y-m-d')) }}" 
                       max="{{ date('Y-m-d') }}" 
                       required>
                <small class="form-text text-muted">When the dealer signed-up</small>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label>Employee Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" 
                       name="employee_name" value="{{ old('employee_name', Auth::user()->name) }}" 
                       placeholder="Who acquired the dealer?" readonly>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label>Area <span class="text-danger">*</span></label>
                <select class="form-control" name="area" required onclick="event.stopPropagation();">
                  <option value="">-- Select Area --</option>
                  @foreach($regions as $region)
                    <option value="{{ $region->id }}" {{ old('area') == $region->id ? 'selected' : '' }}>
                      {{ $region->region }} - {{ $region->province }}{{ $region->district ? ' - ' . $region->district : '' }}
                    </option>
                  @endforeach
                </select>
                <small class="form-text text-muted">Select region and province</small>
              </div>
            </div>
          </div>

          <hr class="my-4">
          <h5 class="mb-3 text-primary">Customer Information</h5>

          <div class="row">
            <div class="col-md-12">
              <div class="form-group">
                <label>Customer Type <span class="text-danger">*</span></label>
                <select class="form-control" name="customer_type" id="customer_type" required>
                  <option value="">-- Select Customer Type --</option>
                  <option value="new" {{ old('customer_type') == 'new' ? 'selected' : '' }}>New Customer</option>
                  <option value="existing" {{ old('customer_type') == 'existing' ? 'selected' : '' }}>Existing Customer</option>
                </select>
              </div>
            </div>
          </div>

          <div class="row" id="existing_customer_section" style="display: none;">
              <div class="col-md-12">
                  <div class="form-group">
                      <label>Select Existing Customer <span class="text-danger">*</span></label>
                      <select id="existing_customer_select"
                              name="existing_customer_select"
                              style="width:100%;"></select>
                      <small class="form-text text-muted">Search by customer name, business name, or contact number</small>
                  </div>
              </div>
          </div>
          <div id="customer_details_fields">
            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label>Customer Name <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" 
                        name="customer_name" id="customer_name" value="{{ old('customer_name') }}" 
                        placeholder="Full name of the customer" required>
                </div>
              </div>
              <div class="col-md-6" id="mother_maiden_name_wrapper" style="display: none;">
                <div class="form-group">
                  <label>Mother Maiden Name <span class="text-danger">*</span></label>
                  <input type="text" class="form-control"
                        name="mother_maiden_name" id="mother_maiden_name" value="{{ old('mother_maiden_name') }}"
                        placeholder="Mother's maiden name" required>
                  @if ($errors->has('mother_maiden_name'))
                    <small class="text-danger">{{ $errors->first('mother_maiden_name') }}</small>
                  @endif
                </div>
              </div>
            </div>

            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label>Contact Number <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" 
                        name="contact_no" id="contact_no" value="{{ old('contact_no') }}" 
                        placeholder="PH number e.g., 09xxxxxxxxx" 
                        minlength="11" maxlength="11" pattern="[0-9]{11}"
                        title="Please enter an 11-digit mobile number."
                        required>
                  <small class="form-text text-muted">Mobile number</small>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Business Name <span class="text-danger" id="business_name_required">*</span></label>
                  <input type="text" class="form-control" 
                        name="business_name" id="business_name" value="{{ old('business_name') }}" 
                        placeholder="e.g., Justin's Store" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Business Type <span class="text-danger">*</span></label>
                  <select class="form-control" name="business_type" id="business_type" required onclick="event.stopPropagation();">
                    <option value="">-- Select Business Type --</option>
                    <option value="Sari-Sari Store" {{ old('business_type') == 'Sari-Sari Store' ? 'selected' : '' }}>Sari-Sari Store</option>
                    <option value="Mini Mart" {{ old('business_type') == 'Mini Mart' ? 'selected' : '' }}>Mini Mart</option>
                    <option value="Retail Shop" {{ old('business_type') == 'Retail Shop' ? 'selected' : '' }}>Retail Shop</option>
                    <option value="Wholesale" {{ old('business_type') == 'Wholesale' ? 'selected' : '' }}>Wholesale</option>
                    <option value="Grocery" {{ old('business_type') == 'Grocery' ? 'selected' : '' }}>Grocery</option>
                    <option value="Hardware Store" {{ old('business_type') == 'Hardware Store' ? 'selected' : '' }}>Hardware Store</option>
                    <option value="Oil & Gas" {{ old('business_type') == 'Oil & Gas' ? 'selected' : '' }}>Oil & Gas</option>
                    <option value="Convenience Store" {{ old('business_type') == 'Convenience Store' ? 'selected' : '' }}>Convenience Store</option>
                    <option value="Super Market" {{ old('business_type') == 'Super Market' ? 'selected' : '' }}>Super Market</option>
                    <option value="Pharmacy" {{ old('business_type') == 'Pharmacy' ? 'selected' : '' }}>Pharmacy</option>
                    <option value="Water Station " {{ old('business_type') == 'Water Station ' ? 'selected' : '' }}>Water Station </option>
                    <option value="Cooperative" {{ old('business_type') == 'Cooperative' ? 'selected' : '' }}>Cooperative</option>
                    <option value="Restaurant" {{ old('business_type') == 'Restaurant' ? 'selected' : '' }}>Restaurant</option>
                    <option value="Bakery" {{ old('business_type') == 'Bakery' ? 'selected' : '' }}>Bakery</option>
                    <option value="Agriculture Supply" {{ old('business_type') == 'Agriculture Supply' ? 'selected' : '' }}>Agriculture Supply</option>
                    <option value="Veterinary Supply" {{ old('business_type') == 'Veterinary Supply' ? 'selected' : '' }}>Veterinary Supply</option>
                    <option value="AgriVet" {{ old('business_type') == 'AgriVet' ? 'selected' : '' }}>AgriVet</option>
                  </select>
                </div>
              </div>
            </div>
          </div>

          <input type="hidden" name="customer_name_hidden" id="customer_name_hidden">
          <input type="hidden" name="contact_no_hidden" id="contact_no_hidden">
          <input type="hidden" name="mother_maiden_name_hidden" id="mother_maiden_name_hidden">
          <input type="hidden" name="business_name_hidden" id="business_name_hidden">
          <input type="hidden" name="business_type_hidden" id="business_type_hidden">

          <div class="row">
            <div class="col-md-12">
              <div class="form-group">
                <label>Business Location <span class="text-danger">*</span></label>
                <small class="form-text text-muted mb-2">Select region, province, city and barangay in sequence</small>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label>Region <span class="text-danger">*</span></label>
                <select class="form-control" id="location_region" name="location_region" required onclick="event.stopPropagation();">
                  <option value="">-- Select Region --</option>
                </select>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label>Province <span class="text-danger">*</span></label>
                <select class="form-control" id="location_province" name="location_province" required onclick="event.stopPropagation();" disabled>
                  <option value="">-- Select Region First --</option>
                </select>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label>City/Municipality <span class="text-danger">*</span></label>
                <select class="form-control" id="location_city" name="location_city" required onclick="event.stopPropagation();" disabled>
                  <option value="">-- Select Province First --</option>
                </select>
              </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label>Barangay <span class="text-danger">*</span></label>
                    <select class="form-control" 
                            name="location_barangay" 
                            id="location_barangay" 
                            required 
                            onclick="event.stopPropagation();" 
                            disabled>
                        <option value="">-- Select City First --</option>
                    </select>
                    <small class="form-text text-muted">Select barangay from the list</small>
                </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label>Postal Code</span></label>
                <input type="text" class="form-control" 
                       name="postal_code" id="postal_code" value="{{ old('postal_code') }}" 
                       placeholder="e.g., 1121">
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label>Street Name, Building, House No. <span class="text-danger">*</span></label>
                <input type="text" class="form-control" 
                       name="street_address" id="street_address" value="{{ old('street_address') }}" 
                       placeholder="e.g., 1868 Kapalaran St" required>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-12">
              <div class="form-group">
                <label>Pin Exact Location</span></label>
                <div class="alert alert-warning d-flex align-items-start" role="alert">
                  <svg width="24" height="24" fill="currentColor" viewBox="0 0 16 16" style="min-width: 24px; margin-right: 10px;">
                    <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
                  </svg>
                  <div>
                    <strong>Place an accurate pin</strong><br>
                    <small>We will deliver to your map location. Please check if it is correct, else click the map to adjust the pin location.</small>
                  </div>
                </div>
                <div id="location_map" style="height: 400px; border-radius: 8px; border: 2px solid #dee2e6;"></div>
                <div class="mt-2 p-2 bg-light rounded">
                  <strong>Current Pin Location:</strong><br>
                  Latitude: <span id="display_lat">{{ old('latitude', '--') }}</span>, Longitude: <span id="display_lng">{{ old('longitude', '--') }}</span>
                </div>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-12">
              <div class="form-group">
                <label>Complete Address Preview</label>
                <textarea class="form-control bg-light" id="full_address_preview" rows="2" readonly>{{ old('location') }}</textarea>
                <input type="hidden" name="location" id="location_hidden" value="{{ old('location') }}">
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-12">
              <div class="form-group">
                <label>Business Image <span class="text-danger">*</span></label>
                <input type="file" class="form-control-file" 
                      name="business_image" 
                      accept="image/jpeg,image/jpg,image/png"
                      required>
                <small class="form-text text-muted">Upload business photo (JPG, JPEG, PNG - Max 5MB)</small>
                <div id="imagePreview" class="mt-2" style="display: none;">
                  <img src="" alt="Preview" style="max-width: 200px; max-height: 200px; border: 1px solid #ddd; border-radius: 4px; padding: 5px;">
                </div>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-12">
              <div class="form-group">
                <label>Awarded Area</label>
                <input type="text" class="form-control" 
                       name="awarded_area" value="{{ old('awarded_area') }}" 
                       placeholder="For Area Distributors">
                <small class="form-text text-muted">Only applicable for Area Distributors</small>
              </div>
            </div>
          </div>

          <hr class="my-4">
          <h5 class="mb-3 text-primary">Package & Program Details</h5>

          <div class="row">
            <div class="col-md-4">
              <div class="form-group">
                <label>Package Type <span class="text-danger">*</span></label>
                <select class="form-control" name="package_type" id="package_type" required onclick="event.stopPropagation();">
                  <option value="">-- Select Package --</option>
                  <option value="EU" {{ old('package_type') == 'EU' ? 'selected' : '' }}>EU - End User</option>
                  <option value="D" {{ old('package_type') == 'D' ? 'selected' : '' }}>D - Dealer</option>
                  <option value="MD" {{ old('package_type') == 'MD' ? 'selected' : '' }}>MD - Mega Dealer</option>
                  <option value="AD" {{ old('package_type') == 'AD' ? 'selected' : '' }}>AD - Area Distributor</option>
                </select>
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label>Purchase Amount <span class="text-danger">*</span></label>
                <input type="number" class="form-control" 
                       name="purchase_amount" value="{{ old('purchase_amount') }}" 
                       placeholder="25000" min="0" step="0.01" required>
              </div>
            </div>
            <div class="col-md-4">
              <div class="form-group">
                <label>Lead Generator <span class="text-danger">*</span></label>
                <select class="form-control" name="lead_generator" id="lead_generator" required onclick="event.stopPropagation();">
                  <option value="">-- Select Lead Generator --</option>
                  <option value="FB" {{ old('lead_generator') == 'FB' ? 'selected' : '' }}>FB</option>
                  <option value="Shopee" {{ old('lead_generator') == 'Shopee' ? 'selected' : '' }}>Shopee</option>
                  <option value="Lazada" {{ old('lead_generator') == 'Lazada' ? 'selected' : '' }}>Lazada</option>
                  <option value="Gaz Lite Website" {{ old('lead_generator') == 'Gaz Lite Website' ? 'selected' : '' }}>Gaz Lite Website</option>
                  <option value="Events" {{ old('lead_generator') == 'Events' ? 'selected' : '' }}>Events</option>
                  <option value="Kaagapay" {{ old('lead_generator') == 'Kaagapay' ? 'selected' : '' }}>Kaagapay</option>
                  <option value="Referral" {{ old('lead_generator') == 'Referral' ? 'selected' : '' }}>Referral</option>
                  <option value="MFI" {{ old('lead_generator') == 'MFI' ? 'selected' : '' }}>MFI</option>
                  <option value="Packworks" {{ old('lead_generator') == 'Packworks' ? 'selected' : '' }}>Packworks</option>
                  <option value="Plant" {{ old('lead_generator') == 'Plant' ? 'selected' : '' }}>Plant</option>
                  <option value="MD" {{ old('lead_generator') == 'MD' ? 'selected' : '' }}>MD</option>
                  <option value="PD" {{ old('lead_generator') == 'PD' ? 'selected' : '' }}>PD</option>
                  <option value="AD" {{ old('lead_generator') == 'AD' ? 'selected' : '' }}>AD</option>
                  <option value="D" {{ old('lead_generator') == 'D' ? 'selected' : '' }}>Dealer</option>
                  <option value="Own Accounts" {{ old('lead_generator') == 'Own Accounts' ? 'selected' : '' }}>Own Accounts</option>
                </select>
                <small class="form-text text-muted">Source of the lead</small>
              </div>
            </div>

            <div class="col-md-4 reference_field" style="display: none;">
              <div class="form-group">
                <label>Reference Number <span class="text-danger reference-required">*</span></label>
                <input type="text" class="form-control" 
                      name="lead_reference" id="lead_reference" value="{{ old('lead_reference') }}" 
                      placeholder="Enter reference number">
                <small class="form-text text-muted">Required for FB, Shopee, and Gaz Lite Website</small>
              </div>
            </div>
            <div class="col-md-4 reference_field" style="display: none;">
              <div class="form-group">
                <label id="fb_name_label">FB Name <span class="text-danger reference-required">*</span></label>
                <input type="text" class="form-control" 
                      name="fb_name" id="fb_name" value="{{ old('fb_name') }}" 
                      placeholder="Enter fb name">
                <small class="form-text text-muted fb_name_hint">Required for FB, Shopee, and Gaz Lite Website</small>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label>Program Type <span class="text-danger program-type-required" style="display: none;">*</span></label>
                <select class="form-control" name="program_type" id="program_type" onclick="event.stopPropagation();" required>
                  <option value="">-- Select Program Type --</option>
                  <option value="Roadshow" {{ old('program_type') == 'Roadshow' ? 'selected' : '' }}>Roadshow</option>
                  <option value="Mini-Roadshow" {{ old('program_type') == 'Mini-Roadshow' ? 'selected' : '' }}>Mini-Roadshow</option>
                  <option value="Non-Roadshow" {{ old('program_type') == 'Non-Roadshow' ? 'selected' : '' }}>Non-Roadshow</option>
                </select>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label>Program Area <span class="text-danger program-area-required" style="display: none;">*</span></label>
                <input type="text" class="form-control" 
                       name="program_area" id="program_area" value="{{ old('program_area') }}" 
                       placeholder="Specify area for Roadshow/Mini-Roadshow">
                <small class="form-text text-muted">Required for Roadshow and Mini-Roadshow</small>
              </div>
            </div>
          </div>

          <hr class="my-4">
          <h5 class="mb-3 text-primary">Delivery Details</h5>

          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label>Status <span class="text-danger">*</span></label>
                <select class="form-control" name="status" id="status-select" required>
                  <option value="">-- Select Status --</option>
                  <option value="Decline" {{ old('status') == 'Decline' ? 'selected' : '' }}>Decline</option>
                  <option value="Interested" {{ old('status') == 'Interested' ? 'selected' : '' }}>Interested</option>
                  <option value="For Delivery" {{ old('status') == 'For Delivery' ? 'selected' : '' }}>For Delivery</option>
                  <option value="Delivered" {{ old('status') == 'Delivered' ? 'selected' : '' }}>Delivered</option>
                </select>
              </div>
            </div>

            <div class="col-md-6 supplier-wrapper hidden">
              <div class="form-group">
                <label>
                  Supplier Name 
                  <span class="text-danger supplier-required">*</span>
                </label>
                <input type="text"
                      class="form-control"
                      name="supplier_name"
                      id="supplier_name"
                      value="{{ old('supplier_name') }}"
                      placeholder="e.g., MD Monicarl, AD Gorospe, PDI">
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6">
              <div class="form-group">
                <label>Target Timeline <span class="text-danger timeline-required" style="display: none;">*</span></label>
                <input type="date" class="form-control" 
                       name="timeline" id="timeline" value="{{ old('timeline') }}">
                <small class="form-text text-muted">Expected timeline</small>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label>Delivery Date</label>
                <input type="date" class="form-control" 
                       name="delivery_date" id="delivery_date" value="{{ old('delivery_date') }}">
                <small class="form-text text-muted">Actual delivery date</small>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-12">
              <div class="form-group">
                <label>Document Attachment</label>
                <input type="file" class="form-control-file" 
                       name="document_attachment" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                <small class="form-text text-muted">Upload supporting documents (PDF, DOC, DOCX, JPG, PNG - Max 5MB)</small>
              </div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-12">
              <div class="form-group">
                <label>Additional Notes</label>
                <textarea class="form-control" 
                          name="additional_notes" rows="3" 
                          placeholder="Any additional information...">{{ old('additional_notes') }}</textarea>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light border" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Register Dealer</button>
        </div>
      </form>
    </div>
  </div>
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
    const contactNumberInput = document.getElementById('contact_no');
    contactNumberInput.type = 'tel';
    contactNumberInput.inputMode = 'numeric';
    contactNumberInput.addEventListener('input', function() {
        // Enforce the limit after sanitizing pasted/autofilled values as well.
        this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11);
        this.setCustomValidity(
            this.value.length > 0 && this.value.length !== 11
                ? 'Please enter exactly 11 digits for the contact number.'
                : ''
        );
    });

    document.getElementById('lead_generator').addEventListener('change', function () {
        const referenceFields = document.querySelectorAll('.reference_field');
        const referenceRequired = document.querySelectorAll('.reference-required');

        const referenceInput = document.getElementById('lead_reference');
        const fbNameInput = document.getElementById('fb_name');
        const fbNameLabel = document.getElementById('fb_name_label');
        const fbNameHint = document.querySelector('.fb_name_hint');



        const isPackworks = this.value === 'Packworks';
        const requiresReference = ['FB', 'Shopee', 'Lazada', 'Gaz Lite Website', 'Packworks'].includes(this.value);

        if (requiresReference) {
            // SHOW ALL reference fields
            referenceFields.forEach(el => el.style.display = 'block');
            referenceRequired.forEach(el => el.style.display = 'inline');

            referenceInput.required = true;
            fbNameInput.required = true;

            if (isPackworks) {
                // Packworks: numeric only, label becomes "Store Name"
                referenceInput.type = 'number';
                referenceInput.placeholder = 'Enter numeric reference number';
                fbNameLabel.innerHTML = 'Store Name <span class="text-danger reference-required">*</span>';
                fbNameInput.placeholder = 'Enter store name';
                if (fbNameHint) fbNameHint.textContent = 'Required for Packworks';
            } else {
                // FB/Shopee/Website: text, label stays "FB Name"
                referenceInput.type = 'text';
                referenceInput.placeholder = 'Enter reference number';
                fbNameLabel.innerHTML = 'FB Name <span class="text-danger reference-required">*</span>';
                fbNameInput.placeholder = 'Enter fb name';
                if (fbNameHint) fbNameHint.textContent = 'Required for FB, Shopee, and Gaz Lite Website';
            }
        } else {
            // HIDE ALL reference fields
            referenceFields.forEach(el => el.style.display = 'none');
            referenceRequired.forEach(el => el.style.display = 'none');

            referenceInput.required = false;
            fbNameInput.required = false;

            // RESET
            referenceInput.type = 'text';
            referenceInput.value = '';
            referenceInput.placeholder = 'Enter reference number';
            fbNameInput.value = '';
            fbNameLabel.innerHTML = 'FB Name <span class="text-danger reference-required">*</span>';
        }
    });


  document.addEventListener('DOMContentLoaded', function() {
      const leadGenerator = document.getElementById('lead_generator');
      if (leadGenerator.value) {
          leadGenerator.dispatchEvent(new Event('change'));
      }
  });
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const imageInput = document.querySelector('input[name="business_image"]');
    const imagePreview = document.getElementById('imagePreview');
    const previewImg = imagePreview.querySelector('img');
    
    if (imageInput) {
        imageInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                if (file.size > 5 * 1024 * 1024) {
                    alert('Image size must not exceed 5MB');
                    this.value = '';
                    imagePreview.style.display = 'none';
                    return;
                }
                
                const validTypes = ['image/jpeg', 'image/jpg', 'image/png'];
                if (!validTypes.includes(file.type)) {
                    alert('Please upload a valid image (JPG, JPEG, or PNG)');
                    this.value = '';
                    imagePreview.style.display = 'none';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    imagePreview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            } else {
                imagePreview.style.display = 'none';
            }
        });
    }

    const BASE_URL = 'https://psgc.cloud/api';
    
    let map, marker;
    let currentLat = 14.6507, currentLng = 121.0494;
    let currentRegionName = '';
    let currentRegionCode = '';
    let currentProvinceName = '';
    let currentCityName = '';
    let geocodeCache = {};
    let geocodeTimeout = null;

    function initMap() {
        map = L.map('location_map').setView([currentLat, currentLng], 13);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(map);

        marker = L.marker([currentLat, currentLng], {
            draggable: true
        }).addTo(map);

        updateCoordinates(currentLat, currentLng);

        marker.on('dragend', function(e) {
            const position = marker.getLatLng();
            updateCoordinates(position.lat, position.lng);
        });

        map.on('click', function(e) {
            marker.setLatLng(e.latlng);
            updateCoordinates(e.latlng.lat, e.latlng.lng);
        });
    }

    function updateCoordinates(lat, lng) {
        currentLat = lat;
        currentLng = lng;
        document.getElementById('display_lat').textContent = lat.toFixed(6);
        document.getElementById('display_lng').textContent = lng.toFixed(6);
        document.getElementById('hidden_latitude').value = lat.toFixed(6);
        document.getElementById('hidden_longitude').value = lng.toFixed(6);
        updateFullAddress();
    }

    function updateFullAddress() {
        const regionSelect = document.getElementById('location_region');
        const provinceSelect = document.getElementById('location_province');
        const citySelect = document.getElementById('location_city');
        const barangaySelect = document.getElementById('location_barangay');
        
        const region = regionSelect.options[regionSelect.selectedIndex]?.text || '';
        const province = provinceSelect.options[provinceSelect.selectedIndex]?.text || '';
        const city = citySelect.options[citySelect.selectedIndex]?.text || '';
        const barangay = barangaySelect.options[barangaySelect.selectedIndex]?.text || '';
        const postal = document.getElementById('postal_code').value;
        const street = document.getElementById('street_address').value;

        if (street && barangay && city && region) {
            let fullAddress = `${street}, ${barangay}, ${city}`;
            
            const isNCRRegion = region.toLowerCase().includes('ncr') || 
                            region.toLowerCase().includes('national capital');
            
            if (isNCRRegion && province === 'Metro Manila') {
                fullAddress += `, Metro Manila`;
            } 
            else if (!isNCRRegion && 
                    province && 
                    province !== '-- Select Province --' && 
                    province !== '-- Select Region First --') {
                fullAddress += `, ${province}`;
            }
            
            fullAddress += `, ${region}`;
            
            if (postal) {
                fullAddress += ` ${postal}`;
            }
            
            document.getElementById('full_address_preview').value = fullAddress;
            document.getElementById('location_hidden').value = fullAddress;
        }
    }

    function showMapLoading() {
        const mapContainer = document.getElementById('location_map');
        let loadingDiv = document.getElementById('map-loading-overlay');
        
        if (!loadingDiv) {
            loadingDiv = document.createElement('div');
            loadingDiv.id = 'map-loading-overlay';
            loadingDiv.innerHTML = `
                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); 
                            background: rgba(255,255,255,0.95); padding: 20px; border-radius: 8px; 
                            box-shadow: 0 2px 10px rgba(0,0,0,0.2); z-index: 1000; text-align: center;">
                    <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <div class="mt-2" style="font-size: 14px; color: #495057;">
                        <strong>Locating barangay...</strong>
                    </div>
                </div>
            `;
            loadingDiv.style.cssText = 'position: absolute; top: 0; left: 0; right: 0; bottom: 0; z-index: 999;';
            mapContainer.appendChild(loadingDiv);
        }
        loadingDiv.style.display = 'block';
    }

    function hideMapLoading() {
        const loadingDiv = document.getElementById('map-loading-overlay');
        if (loadingDiv) {
            loadingDiv.style.display = 'none';
        }
    }

    async function geocodeAddress(barangay, city, province, region) {
        const cacheKey = `${barangay}|${city}|${province}`;
        
        if (geocodeCache[cacheKey]) {
            const cached = geocodeCache[cacheKey];
            map.setView([cached.lat, cached.lng], 16);
            marker.setLatLng([cached.lat, cached.lng]);
            updateCoordinates(cached.lat, cached.lng);
            return;
        }

        showMapLoading();
        
        try {
            const geocodeUrl = "{{ route('geocode.location') }}";
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            
            if (!csrfToken) {
                console.error('CSRF token not found');
                throw new Error('CSRF token missing');
            }

            const response = await fetch(geocodeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    barangay: barangay,
                    city: city,
                    province: province
                })
            });
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            
            if (data.success) {
                const lat = parseFloat(data.lat);
                const lng = parseFloat(data.lng);
                
                geocodeCache[cacheKey] = { lat, lng };
                
                map.setView([lat, lng], 16);
                marker.setLatLng([lat, lng]);
                updateCoordinates(lat, lng);
            } else {
                console.log('Barangay not found, using city coordinates');
                updateMapForCity(city);
            }
        } catch (error) {
            console.error('Geocoding error:', error);
            updateMapForCity(city);
        } finally {
            hideMapLoading();
        }
    }

    async function loadRegions() {
        try {
            const response = await fetch(`${BASE_URL}/regions`);
            const regions = await response.json();
            
            const regionSelect = document.getElementById('location_region');
            regionSelect.innerHTML = '<option value="">-- Select Region --</option>';
            
            regions.forEach(region => {
                const option = document.createElement('option');
                option.value = region.code;
                option.textContent = region.name;
                regionSelect.appendChild(option);
            });
        } catch (error) {
            console.error('Error loading regions:', error);
            alert('Failed to load regions. Please refresh the page.');
        }
    }

    async function restoreLocationCascade() {
        const oldRegion = document.getElementById('old_location_region')?.value || '';
        const oldProvince = document.getElementById('old_location_province')?.value || '';
        const oldCity = document.getElementById('old_location_city')?.value || '';
        const oldBarangay = document.getElementById('old_location_barangay')?.value || '';

        if (!oldRegion) return;

        const regionSelect = document.getElementById('location_region');
        const provinceSelect = document.getElementById('location_province');
        const citySelect = document.getElementById('location_city');
        const barangaySelect = document.getElementById('location_barangay');

        regionSelect.value = oldRegion;
        currentRegionCode = oldRegion;
        currentRegionName = regionSelect.options[regionSelect.selectedIndex]?.text || '';

        if (isNCR(oldRegion, currentRegionName)) {
            provinceSelect.innerHTML = '<option value="NCR" selected>Metro Manila</option>';
            provinceSelect.disabled = true;
            currentProvinceName = 'Metro Manila';
            await loadNCRCities(oldRegion);
        } else {
            try {
                const response = await fetch(`${BASE_URL}/regions/${oldRegion}/provinces`);
                const provinces = await response.json();
                provinceSelect.innerHTML = '<option value="">-- Select Province --</option>';
                provinceSelect.disabled = false;
                provinces.forEach(province => {
                    const option = document.createElement('option');
                    option.value = province.code;
                    option.textContent = province.name;
                    provinceSelect.appendChild(option);
                });
            } catch (error) {
                console.error('Error restoring provinces:', error);
                return;
            }
        }

        if (!oldProvince) { updateFullAddress(); return; }

        provinceSelect.value = oldProvince;
        currentProvinceName = provinceSelect.options[provinceSelect.selectedIndex]?.text || '';

        if (oldProvince !== 'NCR') {
            try {
                const [citiesResponse, municipalitiesResponse] = await Promise.all([
                    fetch(`${BASE_URL}/provinces/${oldProvince}/cities`),
                    fetch(`${BASE_URL}/provinces/${oldProvince}/municipalities`)
                ]);
                const cities = await citiesResponse.json();
                const municipalities = await municipalitiesResponse.json();
                const allCities = [...cities, ...municipalities].sort((a, b) => a.name.localeCompare(b.name));
                citySelect.innerHTML = '<option value="">-- Select City --</option>';
                citySelect.disabled = false;
                allCities.forEach(city => {
                    const option = document.createElement('option');
                    option.value = city.code;
                    option.textContent = city.name;
                    citySelect.appendChild(option);
                });
            } catch (error) {
                console.error('Error restoring cities:', error);
                return;
            }
        }

        if (!oldCity) { updateFullAddress(); return; }

        citySelect.value = oldCity;
        currentCityName = citySelect.options[citySelect.selectedIndex]?.text || '';

        try {
            const response = await fetch(`${BASE_URL}/cities-municipalities/${oldCity}/barangays`);
            const barangays = await response.json();
            barangays.sort((a, b) => a.name.localeCompare(b.name));
            barangaySelect.innerHTML = '<option value="">-- Select Barangay --</option>';
            barangaySelect.disabled = false;
            barangays.forEach(barangay => {
                const option = document.createElement('option');
                option.value = barangay.code;
                option.textContent = barangay.name;
                barangaySelect.appendChild(option);
            });
        } catch (error) {
            console.error('Error restoring barangays:', error);
            return;
        }

        if (!oldBarangay) { updateFullAddress(); return; }

        barangaySelect.value = oldBarangay;
        const barangayName = barangaySelect.options[barangaySelect.selectedIndex]?.text || '';

        updateFullAddress();

        const oldLat = document.getElementById('hidden_latitude')?.value || '';
        const oldLng = document.getElementById('hidden_longitude')?.value || '';

        if (oldLat && oldLng) {
            const lat = parseFloat(oldLat);
            const lng = parseFloat(oldLng);
            if (!isNaN(lat) && !isNaN(lng)) {
                map.setView([lat, lng], 16);
                marker.setLatLng([lat, lng]);
                updateCoordinates(lat, lng);
                return;
            }
        }

        if (barangayName && barangayName !== '-- Select Barangay --') {
            geocodeAddress(barangayName, currentCityName, currentProvinceName, currentRegionName);
            fetchZipCode(parseFloat(document.getElementById('hidden_latitude').value), parseFloat(document.getElementById('hidden_longitude').value));
        }
    }

    function isNCR(regionCode, regionName) {
      return regionCode.startsWith('13') || 
            regionName.toLowerCase().includes('ncr') ||
            regionName.toLowerCase().includes('national capital');
    }

    // document.getElementById('location_region').addEventListener('change', async function() {
    //     const regionCode = this.value;
    //     currentRegionCode = regionCode;
    //     currentRegionName = this.options[this.selectedIndex]?.text || '';
        
    //     const provinceSelect = document.getElementById('location_province');
    //     const citySelect = document.getElementById('location_city');
    //     const barangaySelect = document.getElementById('location_barangay');

    //     citySelect.innerHTML = '<option value="">-- Select City First --</option>';
    //     barangaySelect.innerHTML = '<option value="">-- Select City First --</option>';
    //     citySelect.disabled = true;
    //     barangaySelect.disabled = true;

    //     if (regionCode) {
    //         if (isNCR(regionCode, currentRegionName))
    //             provinceSelect.innerHTML = '<option value="NCR" selected>Metro Manila</option>';
    //             provinceSelect.disabled = true;
    //             currentProvinceName = 'Metro Manila';
                
    //             await loadNCRCities(regionCode);
    //         } else {
    //             provinceSelect.innerHTML = '<option value="">-- Select Province --</option>';
    //             provinceSelect.disabled = false;
                
    //             try {
    //                 provinceSelect.innerHTML = '<option value="">Loading...</option>';
    //                 const response = await fetch(`${BASE_URL}/regions/${regionCode}/provinces`);
    //                 const provinces = await response.json();
                    
    //                 provinceSelect.innerHTML = '<option value="">-- Select Province --</option>';
                    
    //                 provinces.forEach(province => {
    //                     const option = document.createElement('option');
    //                     option.value = province.code;
    //                     option.textContent = province.name;
    //                     provinceSelect.appendChild(option);
    //                 });
    //             } catch (error) {
    //                 console.error('Error loading provinces:', error);
    //                 provinceSelect.innerHTML = '<option value="">-- Error loading --</option>';
    //                 alert('Failed to load provinces.');
    //             }
    //         }
    //     } else {
    //         provinceSelect.innerHTML = '<option value="">-- Select Region First --</option>';
    //         provinceSelect.disabled = true;
    //     }
    //     updateFullAddress();
    // });
    document.getElementById('location_region').addEventListener('change', async function() {
      const regionCode = this.value;
      currentRegionCode = regionCode;
      currentRegionName = this.options[this.selectedIndex]?.text || '';

      const provinceSelect = document.getElementById('location_province');
      const citySelect = document.getElementById('location_city');
      const barangaySelect = document.getElementById('location_barangay');

      citySelect.innerHTML = '<option value="">-- Select City First --</option>';
      barangaySelect.innerHTML = '<option value="">-- Select City First --</option>';
      citySelect.disabled = true;
      barangaySelect.disabled = true;

      if (regionCode) {

          if (isNCR(regionCode, currentRegionName)) {

              provinceSelect.innerHTML = '<option value="NCR" selected>Metro Manila</option>';
              provinceSelect.disabled = true;
              currentProvinceName = 'Metro Manila';

              await loadNCRCities(regionCode);

          } else {

              provinceSelect.innerHTML = '<option value="">-- Select Province --</option>';
              provinceSelect.disabled = false;

              try {
                  provinceSelect.innerHTML = '<option value="">Loading...</option>';
                  const response = await fetch(`${BASE_URL}/regions/${regionCode}/provinces`);
                  const provinces = await response.json();

                  provinceSelect.innerHTML = '<option value="">-- Select Province --</option>';

                  provinces.forEach(province => {
                      const option = document.createElement('option');
                      option.value = province.code;
                      option.textContent = province.name;
                      provinceSelect.appendChild(option);
                  });

              } catch (error) {
                  console.error('Error loading provinces:', error);
                  provinceSelect.innerHTML = '<option value="">-- Error loading --</option>';
              }
          }

      } else {
          provinceSelect.innerHTML = '<option value="">-- Select Region First --</option>';
          provinceSelect.disabled = true;
      }

      updateFullAddress();
  });

    async function loadNCRCities(regionCode) {
        const citySelect = document.getElementById('location_city');
        
        try {
            citySelect.innerHTML = '<option value="">Loading...</option>';
            
            const response = await fetch(`${BASE_URL}/regions/${regionCode}/cities-municipalities`);
            const cities = await response.json();
            
            cities.sort((a, b) => a.name.localeCompare(b.name));
            
            citySelect.innerHTML = '<option value="">-- Select City --</option>';
            citySelect.disabled = false;
            
            cities.forEach(city => {
                const option = document.createElement('option');
                option.value = city.code;
                option.textContent = city.name;
                citySelect.appendChild(option);
            });
            
        } catch (error) {
            console.error('Error loading NCR cities:', error);
            citySelect.innerHTML = '<option value="">-- Error loading --</option>';
            alert('Failed to load cities.');
        }
    }

    document.getElementById('location_province').addEventListener('change', async function() {
        const provinceCode = this.value;
        currentProvinceName = this.options[this.selectedIndex]?.text || '';
        
        const citySelect = document.getElementById('location_city');
        const barangaySelect = document.getElementById('location_barangay');

        citySelect.innerHTML = '<option value="">-- Select City --</option>';
        barangaySelect.innerHTML = '<option value="">-- Select City First --</option>';
        barangaySelect.disabled = true;

        if (provinceCode && provinceCode !== 'NCR') {
            try {
                citySelect.innerHTML = '<option value="">Loading...</option>';
                
                const [citiesResponse, municipalitiesResponse] = await Promise.all([
                    fetch(`${BASE_URL}/provinces/${provinceCode}/cities`),
                    fetch(`${BASE_URL}/provinces/${provinceCode}/municipalities`)
                ]);
                
                const cities = await citiesResponse.json();
                const municipalities = await municipalitiesResponse.json();
                
                const allCities = [...cities, ...municipalities].sort((a, b) => 
                    a.name.localeCompare(b.name)
                );
                
                citySelect.innerHTML = '<option value="">-- Select City --</option>';
                citySelect.disabled = false;
                
                allCities.forEach(city => {
                    const option = document.createElement('option');
                    option.value = city.code;
                    option.textContent = city.name;
                    citySelect.appendChild(option);
                });
            } catch (error) {
                console.error('Error loading cities:', error);
                citySelect.innerHTML = '<option value="">-- Error loading --</option>';
                alert('Failed to load cities. Please try again.');
            }
        } else {
            citySelect.disabled = true;
        }
        updateFullAddress();
    });

    document.getElementById('location_city').addEventListener('change', async function() {
        const cityCode = this.value;
        currentCityName = this.options[this.selectedIndex]?.text || '';
        
        const barangaySelect = document.getElementById('location_barangay');

        barangaySelect.innerHTML = '<option value="">-- Select Barangay --</option>';

        if (cityCode) {
            try {
                barangaySelect.innerHTML = '<option value="">Loading...</option>';
                barangaySelect.disabled = false;
                
                const response = await fetch(`${BASE_URL}/cities-municipalities/${cityCode}/barangays`);
                const barangays = await response.json();
                
                barangays.sort((a, b) => a.name.localeCompare(b.name));
                
                barangaySelect.innerHTML = '<option value="">-- Select Barangay --</option>';
                
                barangays.forEach(barangay => {
                    const option = document.createElement('option');
                    option.value = barangay.code;
                    option.textContent = barangay.name;
                    barangaySelect.appendChild(option);
                });
                
                updateMapForCity(currentCityName);
                
            } catch (error) {
                console.error('Error loading barangays:', error);
                barangaySelect.innerHTML = '<option value="">-- Error loading --</option>';
                alert('Failed to load barangays. Please try again.');
            }
        } else {
            barangaySelect.disabled = true;
        }
        updateFullAddress();
    });

    document.getElementById('location_barangay').addEventListener('change', function() {
        const barangayName = this.options[this.selectedIndex]?.text || '';
        
        if (barangayName && barangayName !== '-- Select Barangay --') {
            if (geocodeTimeout) {
                clearTimeout(geocodeTimeout);
            }
            
            geocodeTimeout = setTimeout(() => {
                geocodeAddress(barangayName, currentCityName, currentProvinceName, currentRegionName);
                if (currentLat && currentLng) {
                  fetchZipCode(currentLat, currentLng);
                }
            }, 300);
        }
        
        updateFullAddress();
    });
    
    async function fetchZipCode(lat, lng) {
      try {
          const response = await fetch("{{ route('get.zipcode') }}", {
              method: "POST",
              headers: {
                  "Content-Type": "application/json",
                  "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute('content')
              },
              body: JSON.stringify({ lat: lat, lng: lng })
          });

          const data = await response.json();

          if (data.success && data.postcode) {
              document.getElementById('postal_code').value = data.postcode;
              updateFullAddress();
          }

      } catch (error) {
          console.error("ZIP code fetch error:", error);
      }
  }

    document.getElementById('postal_code').addEventListener('input', updateFullAddress);
    document.getElementById('street_address').addEventListener('input', updateFullAddress);

    function updateMapForCity(city) {
        const cityCoordinates = {
            'Manila': [14.5995, 120.9842],
            'Quezon City': [14.6760, 121.0437],
            'Makati': [14.5547, 121.0244],
            'Pasig': [14.5764, 121.0851],
            'Taguig': [14.5176, 121.0509],
            'Caloocan': [14.6507, 120.9820],
            'Pasay': [14.5378, 121.0014],
            'Mandaluyong': [14.5794, 121.0359],
            'San Juan': [14.6019, 121.0355],
            'Marikina': [14.6507, 121.1029],
            'Valenzuela': [14.6938, 120.9830],
            'Las Piñas': [14.4454, 120.9830],
            'Parañaque': [14.4793, 121.0198],
            'Muntinlupa': [14.4083, 121.0416],
            'Malabon': [14.6625, 120.9570],
            'Navotas': [14.6674, 120.9402],
            'Pateros': [14.5437, 121.0685],
            
            'Angeles City': [15.1450, 120.5887],
            'Olongapo': [14.8294, 120.2828],
            'San Fernando': [15.0285, 120.6898],
            'Mabalacat': [15.2167, 120.5714],
            'Tarlac City': [15.4754, 120.5964],
            'Balanga': [14.6760, 120.5368],
            
            'Antipolo': [14.5860, 121.1756],
            'Tagaytay': [14.1090, 120.9610],
            'Bacoor': [14.4590, 120.9390],
            'Calamba': [14.2118, 121.1653],
            'Santa Rosa': [14.3123, 121.1114],
            'Batangas City': [13.7565, 121.0583],
            'Lipa': [13.9411, 121.1624],
            'Lucena': [13.9372, 121.6175],
            
            'Cebu City': [10.3157, 123.8854],
            'Mandaue City': [10.3237, 123.9223],
            'Lapu-Lapu City': [10.3103, 123.9494],
            'Bacolod': [10.6560, 122.9500],
            'Iloilo City': [10.7202, 122.5621],
            'Tacloban': [11.2443, 125.0038],
            'Dumaguete': [9.3068, 123.3054],
            
            'Davao City': [7.1907, 125.4553],
            'Cagayan de Oro': [8.4542, 124.6319],
            'Zamboanga City': [6.9214, 122.0790],
            'General Santos': [6.1164, 125.1716],
            'Butuan': [8.9475, 125.5406],
            'Iligan': [8.2280, 124.2452],
            'Cotabato City': [7.2231, 124.2452],
            
            'Baguio': [16.4023, 120.5960],
            'Dagupan': [16.0433, 120.3333],
            'Laoag': [18.1984, 120.5931],
            'Vigan': [17.5747, 120.3869],
            'Santiago': [16.6879, 121.5468],
            'Tuguegarao': [17.6132, 121.7270]
        };
          
        if (cityCoordinates[city]) {
            const coords = cityCoordinates[city];
            map.setView(coords, 14);
            marker.setLatLng(coords);
            updateCoordinates(coords[0], coords[1]);
        }
    }

    $('#registerDealer').on('shown.bs.modal', async function () {
        await loadRegions();

        const oldLat = document.getElementById('hidden_latitude')?.value || '';
        const oldLng = document.getElementById('hidden_longitude')?.value || '';

        if (!map) {
            if (oldLat && oldLng) {
                currentLat = parseFloat(oldLat);
                currentLng = parseFloat(oldLng);
            }
            initMap();
        } else {
            map.invalidateSize();
            if (oldLat && oldLng) {
                const lat = parseFloat(oldLat);
                const lng = parseFloat(oldLng);
                if (!isNaN(lat) && !isNaN(lng)) {
                    map.setView([lat, lng], 16);
                    marker.setLatLng([lat, lng]);
                    updateCoordinates(lat, lng);
                }
            }
        }

        await restoreLocationCascade();
    });

});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    const statusSelect = document.getElementById('status-select');
    const supplierWrapper = document.querySelector('.supplier-wrapper');
    const supplierInput = document.getElementById('supplier_name');
    const timelineInput = document.getElementById('timeline');
    const timelineRequired = document.querySelector('.timeline-required');
    const deliveryDateInput = document.getElementById('delivery_date');
    
    function toggleSupplier() {
        const value = statusSelect.value;
        const requiresTimeline = value !== '' && value !== 'Decline';

        timelineInput.required = requiresTimeline;
        timelineRequired.style.display = requiresTimeline ? 'inline' : 'none';

        if (!requiresTimeline) {
            timelineInput.value = '';
        }

        if (value === 'For Delivery' || value === 'Delivered') {
            supplierWrapper.style.display = 'block';
            supplierInput.required = true;
            deliveryDateInput.required = true;
        } else {
            supplierWrapper.style.display = 'none';
            supplierInput.required = false;
            supplierInput.value = '';
            deliveryDateInput.required = false;
            deliveryDateInput.value = '';
        }
    }

    // Normal change event
    statusSelect.addEventListener('change', toggleSupplier);

    // If using Select2
    if (window.jQuery) {
      $('#status-select').on('change', function () {
          toggleSupplier();
      });
    }

    // On page load (for old() value)
    toggleSupplier();

});
</script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const customerTypeSelect = document.getElementById('customer_type');
    const existingCustomerSection = document.getElementById('existing_customer_section');
    const motherMaidenNameWrapper = document.getElementById('mother_maiden_name_wrapper');
    const motherMaidenNameInput = document.getElementById('mother_maiden_name');
    const packageTypeSelect = document.getElementById('package_type');
    const businessNameInput = document.getElementById('business_name');
    const businessNameRequired = document.getElementById('business_name_required');
    let initialized = false;

    packageTypeSelect.addEventListener('change', toggleBusinessNameRequirement);

    customerTypeSelect.addEventListener('change', function () {
        toggleMotherMaidenRequirement();

        if (this.value === 'existing') {
            existingCustomerSection.style.display = 'block';
            setTimeout(initSelect2, 100);
        } else {
            existingCustomerSection.style.display = 'none';
            clearFields();
        }
    });

    function toggleMotherMaidenRequirement() {
        const isNewCustomer = customerTypeSelect.value === 'new';

        if (motherMaidenNameWrapper) {
            motherMaidenNameWrapper.style.display = isNewCustomer ? 'block' : 'none';
        }

        if (motherMaidenNameInput) {
            motherMaidenNameInput.required = isNewCustomer;
        }
    }

    function toggleBusinessNameRequirement() {
        const isRequired = packageTypeSelect.value !== 'EU';

        businessNameInput.required = isRequired;
        businessNameRequired.style.display = isRequired ? 'inline' : 'none';
    }

    function initSelect2() {
        if (initialized) {
            $('#existing_customer_select').select2('open');
            return;
        }

        $('#existing_customer_select').select2({
            dropdownParent: $('body'),
            width: '100%',
            placeholder: '-- Search for existing customer --',
            allowClear: true,
            minimumInputLength: 0,
            ajax: {
                url: '{{ route("tds.existing-customers") }}',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return { search: params.term || '' };
                },
                processResults: function (res) {
                    return { results: res.results || [] };
                },
                cache: true
            },
            language: {
                noResults: function () { return 'No existing customers found.'; },
                searching: function () { return 'Searching…'; }
            }
        });

        $('#existing_customer_select').on('select2:select', function (e) {
            const d = e.params.data;
            setVal('customer_name', d.customer_name);
            setVal('contact_no', d.contact_no);
            setVal('mother_maiden_name', d.mother_maiden_name);
            setVal('business_name', d.business_name);
            setVal('business_type', d.business_type);
        });

        $('#existing_customer_select').on('select2:clear', clearFields);

        initialized = true;

        setTimeout(function () {
            $('#existing_customer_select').select2('open');
        }, 50);
    }

    function setVal(id, val) {
        const el = document.getElementById(id);
        if (el) el.value = val || '';
    }

    function clearFields() {
        ['customer_name', 'contact_no', 'mother_maiden_name', 'business_name', 'business_type']
            .forEach(function (id) {
                setVal(id, '');
            });
    }

    $('#registerDealer').on('shown.bs.modal', function () {
        toggleMotherMaidenRequirement();

        if (customerTypeSelect.value === 'existing') {
            existingCustomerSection.style.display = 'block';
            setTimeout(initSelect2, 150);
        }
    });

    $('#registerDealer').on('hidden.bs.modal', function () {
        const hasOldValues = document.getElementById('old_location_region')?.value || '';
        if (hasOldValues) return;
        customerTypeSelect.value = '';
        toggleMotherMaidenRequirement();
        existingCustomerSection.style.display = 'none';
        clearFields();
        if (initialized) {
            $('#existing_customer_select').val(null).trigger('change');
        }
    });

    toggleMotherMaidenRequirement();
    toggleBusinessNameRequirement();
  });
</script>
