<div class="d-flex justify-content-end sticky" >
    {{ $all_training_courses->withQueryString()->links('pagination::bootstrap-5') }}
</div>


<table id="all-training-courses-table" class="table table-bordered table-responsive table-hover align-middle caption-top" width="100%" >
    <thead class="table-light text-center col-small">
        <tr>
            <th class="col-small">Training No</th>
            <th class="col-medium">Course ID</th>
            <th class="col-medium">Course Name</th>
            <th class="col-medium">Start Date</th>
            <th class="col-medium">End Date</th>

        </tr>
    </thead>

    <tbody class="text-center">
        @foreach($all_training_courses as $training_course)
            <tr>
                
                <td>{{ $training_course->training_no }}</td>
                <td>{{ $training_course->course_id }}</td>
                <td>{{ $training_course->course_name }}</td>
                <td>{{ $training_course->start_date }}</td>
                <td>{{ $training_course->end_date }}</td>
                
            </tr>
        @endforeach
    </tbody>

</table>