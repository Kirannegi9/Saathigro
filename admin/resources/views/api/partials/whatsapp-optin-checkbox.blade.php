{{-- WhatsApp Opt-in Checkbox for Checkout --}}
<div class="form-group mt-3">
    <label class="toggle-switch h--45px toggle-switch-sm d-flex justify-content-between border rounded px-3 py-2 form-control">
        <span class="d-flex align-items-center">
            <strong>{{ translate('Receive Order Updates via WhatsApp') }}</strong>
            <span class="form-label-secondary d-flex ml-1" data-toggle="tooltip" data-placement="right"
                  data-original-title="{{ translate('Get instant order confirmations and status updates via WhatsApp') }}">
                <img src="{{ asset('public/assets/admin/img/info-circle.svg') }}" alt="info" width="16">
            </span>
        </span>
        <input type="checkbox" class="toggle-switch-input" name="whatsapp_optin" value="1">
        <span class="toggle-switch-label"><span class="toggle-switch-indicator"></span></span>
    </label>
</div>
