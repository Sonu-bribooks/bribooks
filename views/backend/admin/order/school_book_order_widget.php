<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="row">
	<div class="col-12">
		<div class="card widget-inline mb-3">
			<div class="card-body p-0">
				<div class="row no-gutters">
					<div class="col-sm-6 col-xl-3">
						<div class="card shadow-none m-0 border-left">
							<div class="card-body text-center">
								<i class="mdi mdi-book-multiple text-primary" style="font-size: 24px;"></i>
								<h3><span id="widget-total"><?= (int)($summary['total'] ?? 0) ?></span></h3>
								<p class="text-muted font-15 mb-0"><?= _l('total_books') ?></p>
							</div>
						</div>
					</div>

					<div class="col-sm-6 col-xl-3">
						<div class="card shadow-none m-0 border-left">
							<div class="card-body text-center">
								<i class="mdi mdi-check-circle-outline text-success" style="font-size: 24px;"></i>
								<h3><span id="widget-accepted" class="text-success"><?= (int)($summary['accepted'] ?? 0) ?></span></h3>
								<p class="text-muted font-15 mb-0"><?= _l('accepted') ?></p>
							</div>
						</div>
					</div>

					<div class="col-sm-6 col-xl-3">
						<div class="card shadow-none m-0 border-left">
							<div class="card-body text-center">
								<i class="mdi mdi-close-circle-outline text-danger" style="font-size: 24px;"></i>
								<h3><span id="widget-rejected" class="text-danger"><?= (int)($summary['rejected'] ?? 0) ?></span></h3>
								<p class="text-muted font-15 mb-0"><?= _l('rejected') ?></p>
							</div>
						</div>
					</div>

					<div class="col-sm-6 col-xl-3">
						<div class="card shadow-none m-0 border-left">
							<div class="card-body text-center">
								<i class="mdi mdi-clock-outline text-warning" style="font-size: 24px;"></i>
								<h3><span id="widget-pending" class="text-warning"><?= (int)($summary['pending'] ?? 0) ?></span></h3>
								<p class="text-muted font-15 mb-0"><?= _l('pending') ?></p>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<script>
$(document).ready(function() {
    $('#ajax-datatable').on('xhr.dt', function(e, settings, json, xhr) {
        if (json && json.summary) {
            $('#widget-total').text(json.summary.total);
            $('#widget-accepted').text(json.summary.accepted);
            $('#widget-rejected').text(json.summary.rejected);
            $('#widget-pending').text(json.summary.pending);
        }
    });
});
</script>
