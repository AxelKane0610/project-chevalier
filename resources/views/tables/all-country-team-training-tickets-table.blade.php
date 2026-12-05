<div class="d-flex justify-content-end sticky" >
    {{ $all_country_team_training_tickets->withQueryString()->links('pagination::bootstrap-5') }}
</div>

<table id="your-team-country-tickets-table" class="table table-bordered table-responsive table-hover align-middle caption-top" width="100%" >
    <thead>
        <tr class="table-light text-center col-small">
            <th class="col-small"></th>
            <th class="col-medium">User Owner</th>
            <th class="col-medium">Training No</th>
            <th class="col-medium">Status</th>
            <th class="col-medium">Start Date</th>
            <th class="col-medium">End Date</th>

        </tr>
    </thead>

    <tbody class="text-center">
        

        @foreach($all_country_team_training_tickets as $ticket)
            <tr>
                <td>
                    <a href= "/training-ticket-details/{{ $ticket->id }}" class="button">
                        <button><i class="ti-arrow-right"></i>
                        </button>
                    </a>
                </td>
                <td>{{ $ticket->user_owner->fullname }}</td>
                <td>{{ $ticket->training_no }}</td>
                <td>
                    <span class="badge rounded-pill bg-{{ $ticket->status_data['color'] ?? 'primary' }} px-3 py-2">
                        {{ $ticket->status_data['text'] }}
                    </span>
                </td>
                <td>{{ $ticket->start_date }}</td>
                <td>{{ $ticket->end_date }}</td>
                
                
            </tr>


        @endforeach
    </tbody>

</table>