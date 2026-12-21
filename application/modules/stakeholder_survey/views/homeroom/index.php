<div class="card">
  <div class="header">
    <h4 class="title">Stakeholder Survey &mdash; <?= htmlspecialchars($homeroom_class['class_label'], ENT_QUOTES, 'UTF-8'); ?></h4>
    <p class="category">Menampilkan hasil survey khusus kelas wali kelas Anda.</p>
  </div>
  <div class="content">
    <table class="table table-striped" id="homeroom_survey_table">
      <thead>
        <tr>
          <th>Period</th>
          <th>Title</th>
          <th>Class</th>
          <th>Required</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($surveys)): ?>
          <?php foreach ($surveys as $survey): ?>
            <tr>
              <td><?= htmlspecialchars($survey['tahun'] . ' - ' . $survey['report_type'], ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?= htmlspecialchars($survey['title'], ENT_QUOTES, 'UTF-8'); ?></td>
              <td><span class="label label-info"><?= htmlspecialchars($survey['homeroom_class_label'], ENT_QUOTES, 'UTF-8'); ?></span></td>
              <td><?= $survey['is_mandatory'] === 'Y' ? 'Yes' : 'No'; ?></td>
              <td>
                <?php if ($survey['is_active'] === 'Y'): ?>
                  <span class="label label-success">Active</span>
                <?php else: ?>
                  <span class="label label-default">Inactive</span>
                <?php endif; ?>
              </td>
              <td>
                <a class="btn btn-xs btn-success" href="<?= base_url('stakeholder_survey/homeroom_results/' . (int) $survey['id']); ?>">Results</a>
                <a class="btn btn-xs btn-primary" href="<?= base_url('stakeholder_survey/homeroom_responses/' . (int) $survey['id']); ?>">Responses</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="6" class="text-center">No surveys available for your homeroom class.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
