<?php
// Function to generate avatar background color based on name
function getAvatarColor($name) {
    $colors = ['#f5a623', '#bd10e0', '#4a90e2', '#50e3c2', '#b8e986', '#e74c3c', '#9b59b6', '#34495e', '#16a085', '#27ae60', '#2980b9', '#f39c12', '#d35400'];
    $hash = 0;
    for ($i = 0; $i < strlen($name); $i++) {
        $hash = ord($name[$i]) + (($hash << 5) - $hash);
    }
    $index = abs($hash % count($colors));
    return $colors[$index];
}

// Function to get initials
function getInitials($name) {
    $words = explode(" ", $name);
    $initials = "";
    foreach ($words as $w) {
        if(!empty($w)){
            $initials .= strtoupper($w[0]);
        }
        if(strlen($initials) >= 2) break;
    }
    return $initials;
}
?>
<style>
.custom-tabs {
    background-color: #5b2a86;
    border-radius: 8px 8px 0 0;
    padding: 10px 20px 0;
    margin-bottom: 0;
    display: flex;
    gap: 15px;
}
.custom-tabs a {
    color: rgba(255,255,255,0.8);
    text-decoration: none;
    padding: 12px 20px;
    border-radius: 8px 8px 0 0;
    font-weight: bold;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 15px;
}
.custom-tabs a:hover {
    color: white;
    background-color: rgba(255,255,255,0.1);
}
.custom-tabs a.active {
    background-color: #f4f3ef;
    color: #5b2a86;
}
.student-list {
    background: white;
    border-radius: 8px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.05);
    padding: 15px 0;
}
.student-item {
    display: flex;
    align-items: center;
    padding: 10px 15px;
    cursor: pointer;
    text-decoration: none;
    color: #333;
    transition: background 0.2s;
}
.student-item:hover {
    background: #f9f9f9;
}
.student-item.active {
    background: #5b2a86;
    color: white;
}
.student-item.active .text-muted {
    color: rgba(255,255,255,0.8) !important;
}
.avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: bold;
    font-size: 16px;
    margin-right: 15px;
    flex-shrink: 0;
}
.avatar-class {
    background: #5b2a86;
}
.feed-item {
    background: white;
    border-radius: 8px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.05);
    padding: 20px;
    margin-bottom: 20px;
}
.feed-header {
    display: flex;
    align-items: center;
    margin-bottom: 15px;
}
.feed-title {
    font-size: 16px;
    font-weight: bold;
    color: #5b2a86;
    margin-bottom: 15px;
}
.feed-content {
    background: #f9f9f9;
    border: 1px solid #eee;
    border-radius: 8px;
    padding: 20px;
    text-align: center;
    margin-bottom: 15px;
}
.feed-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 15px;
    border-top: 1px solid #eee;
}
.journal-comment-text {
    overflow-wrap: anywhere;
    word-break: break-word;
}
</style>

<div class="row">
    <div class="col-md-12">
        <div class="custom-tabs">
            <a href="<?php echo base_url('n_asynchronous_activities/journal'); ?>" class="active"><i class="fa fa-book"></i> Journal</a>
            <a href="<?php echo base_url('n_asynchronous_activities'); ?>"><i class="fa fa-lightbulb-o"></i> Activities</a>
        </div>
    </div>
</div>

<div class="row" style="margin-top: 20px;">
    <!-- Sidebar -->
    <div class="col-md-3">
        <div class="student-list">
            <a href="<?php echo base_url('n_asynchronous_activities/journal'); ?>" class="student-item <?php echo ($selected_student == null) ? 'active' : ''; ?>">
                <div class="avatar avatar-class"><i class="fa fa-users"></i></div>
                <div>
                    <div style="font-weight: bold;">Class Journal</div>
                </div>
            </a>
            <hr style="margin: 10px 0;">
            
            <?php foreach($students as $s): ?>
                <a href="<?php echo base_url('n_asynchronous_activities/journal/'.$s['id']); ?>" class="student-item <?php echo ($selected_student == $s['id']) ? 'active' : ''; ?>">
                    <div class="avatar" style="background-color: <?php echo getAvatarColor($s['nama']); ?>;">
                        <?php echo getInitials($s['nama']); ?>
                    </div>
                    <div>
                        <div style="font-weight: bold;"><?php echo htmlspecialchars($s['nama']); ?></div>
                        <div class="text-muted" style="font-size: 12px;"><?php echo $s['post_count']; ?> posts</div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="col-md-9">
        <?php if(empty($feed)): ?>
            <div class="alert alert-info" style="border-radius: 8px;">No submissions found for this selection.</div>
        <?php else: ?>
            <?php foreach($feed as $item): ?>
                <div class="feed-item">
                    <div class="feed-header">
                        <div class="avatar" style="background-color: <?php echo getAvatarColor($item['student_name']); ?>;">
                            <?php echo getInitials($item['student_name']); ?>
                        </div>
                        <div>
                            <div style="font-weight: bold; font-size: 16px;"><?php echo htmlspecialchars($item['student_name']); ?></div>
                            <div class="text-muted" style="font-size: 12px;">
                                <?php echo !empty($item['submitted_at']) ? date('M d, Y h:i A', strtotime($item['submitted_at'])) : 'Recently'; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="feed-title">
                        In response to: <?php echo htmlspecialchars($item['activity_title']); ?>
                    </div>
                    
                    <div class="feed-content">
                        <?php if(!empty($item['student_link'])): ?>
                            <a href="<?php echo $item['student_link']; ?>" target="_blank" style="display:inline-block;">
                                <img src="https://image.thum.io/get/maxAge/12/width/700/<?php echo $item['student_link']; ?>" 
                                     alt="Submission Preview" 
                                     style="max-width: 100%; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); transition: transform 0.2s;"
                                     onmouseover="this.style.transform='scale(1.02)'" onmouseout="this.style.transform='scale(1)'"
                                     onerror="this.parentElement.style.display='none'; this.parentElement.nextElementSibling.style.display='block';">
                            </a>
                            <div style="display:none; padding: 20px;">
                                <i class="fa fa-link" style="font-size: 40px; color: #ccc; margin-bottom: 10px;"></i><br>
                                <a href="<?php echo $item['student_link']; ?>" target="_blank" class="btn btn-default">Open Link</a>
                            </div>
                        <?php else: ?>
                            <div style="padding: 40px;">
                                <i class="fa fa-file-text-o" style="font-size: 50px; color: #ddd; margin-bottom: 15px;"></i>
                                <p class="text-muted">Submitted</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if(!empty($item['student_note'])): ?>
                        <div style="margin-bottom: 15px; padding: 10px; background: #fdfdfd; border-left: 3px solid #5b2a86;">
                            <strong>Student Note:</strong> <?php echo nl2br(htmlspecialchars($item['student_note'])); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if(!empty($item['comments_list'])): ?>
                        <div style="background: #fdfdfd; border-radius: 8px; padding: 15px; margin-bottom: 15px; border: 1px solid #eee;">
                            <h5 style="margin-top: 0; margin-bottom: 10px; font-size: 14px; color: #555;"><i class="fa fa-comments-o"></i> Comments</h5>
                            <?php foreach($item['comments_list'] as $comment): ?>
                                <div style="margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px dashed #eee;">
                                    <div style="display: flex; align-items: center; margin-bottom: 5px;">
                                        <div class="avatar" style="width: 24px; height: 24px; font-size: 10px; margin-right: 10px; background-color: <?php echo getAvatarColor($comment['user_name']); ?>;">
                                            <?php echo getInitials($comment['user_name']); ?>
                                        </div>
                                        <strong style="font-size: 13px;"><?php echo htmlspecialchars($comment['user_name']); ?></strong>
                                        <span style="font-size: 11px; color: #999; margin-left: 10px;"><?php echo date('M d, Y h:i A', strtotime($comment['created_at'])); ?></span>
                                    </div>
                                    <div class="journal-comment-text" style="font-size: 13px; padding-left: 34px;">
                                        <?php echo nl2br(htmlspecialchars($comment['comment_text'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="feed-footer">
                        <div style="display: flex; gap: 10px;">
                            <button class="btn btn-sm <?php echo $item['is_liked'] ? 'btn-danger' : 'btn-default'; ?>" onclick="toggleLike(<?php echo $item['id']; ?>, this)">
                                <i class="fa fa-heart"></i> <span class="like-count"><?php echo $item['total_likes']; ?></span> Like
                            </button>
                            <button class="btn btn-sm btn-default" onclick="focusComment(<?php echo $item['id']; ?>)">
                                <i class="fa fa-comment"></i> <?php echo $item['total_comments']; ?> Comment
                            </button>
                        </div>
                        <div>
                            <?php if($item['status'] == 'Approved' || $item['status'] == 'Graded'): ?>
                                <span class="label label-success" style="font-size: 13px; padding: 6px 10px; border-radius: 20px;"><i class="fa fa-check"></i> Approved</span>
                            <?php else: ?>
                                <button class="btn btn-sm btn-primary" style="color:white;background: #e91e63; border-color: #e91e63; border-radius: 20px;" onclick="approvePost(<?php echo $item['id']; ?>, this)">Review & Approve</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div id="commentSection_<?php echo $item['id']; ?>" style="display: none; padding: 15px; border-top: 1px solid #eee; background: #fafafa; border-radius: 0 0 8px 8px;">
                        <div style="display: flex; gap: 10px;">
                            <input type="text" id="commentInput_<?php echo $item['id']; ?>" class="form-control" placeholder="Write a comment..." style="border-radius: 20px;">
                            <button class="btn btn-primary" style="border-radius: 20px;" onclick="submitJournalComment(<?php echo $item['id']; ?>, this)">Post</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleLike(id, btn) {
    $.ajax({
        url: '<?php echo base_url("n_asynchronous_activities/toggle_like"); ?>',
        type: 'POST',
        data: {id_assignment: id},
        dataType: 'json',
        success: function(res) {
            if(res.status == 'ok') {
                $(btn).find('.like-count').text(res.total_likes);
                if(res.action == 'liked') {
                    $(btn).removeClass('btn-default').addClass('btn-danger');
                } else {
                    $(btn).removeClass('btn-danger').addClass('btn-default');
                }
            }
        }
    });
}

function focusComment(id) {
    $('#commentSection_' + id).slideToggle(200, function() {
        if($(this).is(':visible')) {
            $('#commentInput_' + id).focus();
        }
    });
}

function submitJournalComment(id, btn) {
    var comment = $('#commentInput_' + id).val().trim();
    if(!comment) return;
    
    var $btn = $(btn);
    $btn.prop('disabled', true).text('...');
    
    $.ajax({
        url: '<?php echo base_url("n_asynchronous_activities/add_comment"); ?>',
        type: 'POST',
        data: { id_assignment: id, comment: comment },
        dataType: 'json',
        success: function(res) {
            if(res.status === 'ok') {
                window.location.reload();
            } else {
                $btn.prop('disabled', false).text('Post');
            }
        },
        error: function() {
            $btn.prop('disabled', false).text('Post');
        }
    });
}

function approvePost(id, btn) {
    $.ajax({
        url: '<?php echo base_url("n_asynchronous_activities/approve_assignment"); ?>',
        type: 'POST',
        data: {id_assignment: id},
        dataType: 'json',
        success: function(res) {
            if(res.status == 'ok') {
                $(btn).replaceWith('<span class="label label-success" style="font-size: 13px; padding: 6px 10px; border-radius: 20px;"><i class="fa fa-check"></i> Approved</span>');
            }
        }
    });
}
</script>
