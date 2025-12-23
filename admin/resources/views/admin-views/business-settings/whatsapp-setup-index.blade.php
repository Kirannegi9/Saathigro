@extends('layouts.admin.app')

@section('title', translate('Product Setup'))

@section('content')
<div class="content container-fluid">
    @include('admin-views.business-settings.partial.business-settings-navmenu')

    <div class="tab-content">
        <div class="tab-pane fade show active" id="business-setting">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('admin.business-settings.store.whatsapp-setup-update') }}" method="post" enctype="multipart/form-data">
                        @csrf
                        @php
                            $wa_enabled               = \App\CentralLogics\Helpers::get_business_settings('wa_meta_enabled') == 1;
                            $wa_phone_number_id       = \App\CentralLogics\Helpers::get_business_settings('wa_phone_number_id');
                            $wa_business_account_id   = \App\CentralLogics\Helpers::get_business_settings('wa_business_account_id');
                            $wa_permanent_token       = \App\CentralLogics\Helpers::get_business_settings('wa_permanent_token');
                            $wa_app_id                = \App\CentralLogics\Helpers::get_business_settings('wa_app_id');
                            $wa_app_secret            = \App\CentralLogics\Helpers::get_business_settings('wa_app_secret');
                            $wa_verify_token          = \App\CentralLogics\Helpers::get_business_settings('wa_verify_token');
                            $wa_template_order_confirm= \App\CentralLogics\Helpers::get_business_settings('wa_template_order_confirm');
                            $wa_template_order_status = \App\CentralLogics\Helpers::get_business_settings('wa_template_order_status');
                            $wa_test_recipient        = \App\CentralLogics\Helpers::get_business_settings('wa_test_recipient');
                        @endphp

                        <div class="card mt-4">
                            <div class="card-header">
                                <h5 class="card-title mb-0">{{ translate('Meta WhatsApp Settings') }}</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    {{-- Enable / Disable --}}
                                    <div class="col-12">
                                        <label class="toggle-switch h--45px toggle-switch-sm d-flex justify-content-between border rounded px-3 py-0 form-control mb-3">
                                            <span class="d-flex align-items-center">
                                                <strong>{{ translate('Enable WhatsApp Order Messages') }}</strong>
                                                <span class="form-label-secondary d-flex ml-1" data-toggle="tooltip" data-placement="right"
                                                      data-original-title="{{ translate('Turn on to send order confirmations & status updates via WhatsApp.') }}">
                                                    <img src="{{ asset('public/assets/admin/img/info-circle.svg') }}" alt="info">
                                                </span>
                                            </span>
                                            <input type="checkbox" class="toggle-switch-input" name="wa_meta_enabled" {{ $wa_enabled ? 'checked' : '' }}>
                                            <span class="toggle-switch-label"><span class="toggle-switch-indicator"></span></span>
                                        </label>
                                    </div>

                                    {{-- Phone Number ID --}}
                                    <div class="col-md-4 col-sm-6">
                                        <div class="form-group mb-3">
                                            <label class="input-label">{{ translate('WhatsApp Phone Number ID') }}</label>
                                            <input type="text" name="wa_phone_number_id" value="{{ $wa_phone_number_id }}" class="form-control" placeholder="123456789012345">
                                        </div>
                                    </div>

                                    {{-- Business Account ID --}}
                                    <div class="col-md-4 col-sm-6">
                                        <div class="form-group mb-3">
                                            <label class="input-label">{{ translate('WhatsApp Business Account ID') }}</label>
                                            <input type="text" name="wa_business_account_id" value="{{ $wa_business_account_id }}" class="form-control" placeholder="987654321098765">
                                        </div>
                                    </div>

                                    {{-- Permanent Token --}}
                                    <div class="col-md-4 col-sm-6">
                                        <div class="form-group mb-3">
                                            <label class="input-label">{{ translate('Permanent Access Token') }}</label>
                                            <input type="password" name="wa_permanent_token" value="{{ $wa_permanent_token }}" class="form-control" autocomplete="new-password" placeholder="EAAG...">
                                        </div>
                                    </div>

                                    {{-- App ID --}}
                                    <div class="col-md-4 col-sm-6">
                                        <div class="form-group mb-3">
                                            <label class="input-label">{{ translate('Meta App ID') }}</label>
                                            <input type="text" name="wa_app_id" value="{{ $wa_app_id }}" class="form-control" placeholder="1234567890">
                                        </div>
                                    </div>

                                    {{-- App Secret --}}
                                    <div class="col-md-4 col-sm-6">
                                        <div class="form-group mb-3">
                                            <label class="input-label">{{ translate('Meta App Secret') }}</label>
                                            <input type="password" name="wa_app_secret" value="{{ $wa_app_secret }}" class="form-control" autocomplete="new-password">
                                        </div>
                                    </div>

                                    {{-- Verify Token --}}
                                    <div class="col-md-4 col-sm-6">
                                        <div class="form-group mb-3">
                                            <label class="input-label">{{ translate('Webhook Verify Token') }}</label>
                                            <input type="text" name="wa_verify_token" value="{{ $wa_verify_token }}" class="form-control" placeholder="my-secret-token">
                                        </div>
                                    </div>

                                    {{-- Template Names --}}
                                    <div class="col-md-4 col-sm-6">
                                        <div class="form-group mb-3">
                                            <label class="input-label">{{ translate('Order Confirmation Template Name') }}</label>
                                            <input type="text" name="wa_template_order_confirm" value="{{ $wa_template_order_confirm }}" class="form-control" placeholder="order_confirm_v1">
                                        </div>
                                    </div>

                                    <div class="col-md-4 col-sm-6">
                                        <div class="form-group mb-3">
                                            <label class="input-label">{{ translate('Order Status Update Template Name') }}</label>
                                            <input type="text" name="wa_template_order_status" value="{{ $wa_template_order_status }}" class="form-control" placeholder="order_status_v1">
                                        </div>
                                    </div>

                                    {{-- Test recipient --}}
                                    <div class="col-md-4 col-sm-6">
                                        <div class="form-group mb-3">
                                            <label class="input-label">{{ translate('Test Recipient Number (+CountryCode)') }}</label>
                                            <input type="text" name="wa_test_recipient" value="{{ $wa_test_recipient }}" class="form-control" placeholder="+911234567890">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex justify-content-end">
                                <button type="reset" class="btn btn--reset">{{ translate('reset') }}</button>
                                <button type="{{ env('APP_MODE') != 'demo' ? 'submit' : 'button' }}" class="btn btn--primary call-demo ml-2">{{ translate('save') }}</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
