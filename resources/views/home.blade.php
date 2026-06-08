@extends('layouts.app')

@section('content')
<div class="container">

    @if(session('success'))
        <div class="alert alert-success message">
            {{ session('success') }}
        </div>
    @endif

    <div class="row justify-content-center">
        <div class="col-md-15">
            <div class="card">
                <div class="card-header">{{ __('Dashboard') }}</div>

                <div class="card-body">
                    
                    <div id="error-message"></div>
                    @if(!empty($error))
                        <div class="alert alert-danger">
                            {{ $error }}
                        </div>
                    @else
                        <table id="prediction-table" class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tier</th>
                                    <th>Tenure</th>
                                    <th>Visits</th>
                                    <th>Spend</th>
                                    <th>Last Visit</th>
                                    <th>Churn Probability</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                        </table>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {

    $('#prediction-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("home") }}',
                error: function(xhr) {

                let message = 'Unknown error';

                if (xhr.responseJSON?.error) {
                    message = xhr.responseJSON.error;
                }

                $('#error-message').html(
                    '<div class="alert alert-danger">' + message + '</div>'
                );
            }
        },
        columns: [
            {data: 'id', name: 'id'},
            {data: 'tier', name: 'tier'},
            {data: 'tenure_months', name: 'tenure_months'},
            {data: 'visits_30d', name: 'visits_30d'},
            {data: 'spend_30d', name: 'spend_30d'},
            {data: 'last_visit_at', name: 'last_visit_at'},
            {data: 'churn_probability', name: 'churn_probability'},
            {data: 'action', name: 'action', orderable: false, searchable: false}
        ]
    });

});
</script>
@endpush

