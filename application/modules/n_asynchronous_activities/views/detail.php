<?php
$count_completed = 0;
$count_waiting = 0;
$count_not_started = 0;
foreach($student_assignments as $s) {
    if($s['status'] == 'Approved' || $s['status'] == 'Graded') $count_completed++;
    else if($s['status'] == 'Submitted') $count_waiting++;
    else $count_not_started++; 
}

// Extract header thumbnail
$link = $activity['link_activities'];
$header_thumb = "https://image.thum.io/get/maxAge/12/width/700/" . $link;
?>

<style>
.activity-header-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
    display: flex;
    border: 1px solid #eaeaea;
}
.activity-header-thumb {
    width: 260px;
    height: 160px;
    background-color: #f1f3f5;
    border-radius: 8px;
    margin-right: 25px;
    background-size: cover;
    background-position: center;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #adb5bd;
    font-size: 40px;
}
.activity-header-info {
    flex: 1;
    display: flex;
    flex-direction: column;
}
.activity-header-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
}
.activity-header-title {
    font-size: 22px;
    font-weight: 700;
    margin-top: 0;
    margin-bottom: 20px;
    color: #212529;
}
.activity-stats {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
    color: #495057;
    font-size: 14px;
    font-weight: 500;
}
.activity-stats span i { margin-right: 6px; }
.stat-completed { color: #28a745; }
.stat-waiting { color: #28a745; } /* Used green circle check like image */
.stat-not-started { color: #6c757d; }

.activity-meta {
    font-size: 13px;
    color: #6c757d;
    display: flex;
    gap: 25px;
    margin-top: auto;
}
.activity-meta i { margin-right: 6px; }

/* Grid for students */
.student-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
    gap: 15px;
}
.student-card {
    background: #fff;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 5px rgba(0,0,0,0.06);
    display: flex;
    flex-direction: column;
    text-decoration: none !important;
    color: inherit;
    transition: transform 0.2s, box-shadow 0.2s;
    border: 1px solid #f1f3f5;
    cursor: pointer;
}
.student-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 6px 12px rgba(0,0,0,0.1);
}
.student-card-preview {
    height: 140px;
    background-color: #e9ecef;
    background-size: cover;
    background-position: center;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #adb5bd;
    font-size: 24px;
}
.student-card-preview.empty {
    background-color: #f8f9fa;
}
.student-card-name {
    padding: 12px 10px;
    text-align: center;
    font-size: 14px;
    font-weight: 600;
    color: #343a40;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    border-top: 1px solid #f1f3f5;
    background-color: #fff;
}
.student-status-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    font-size: 10px;
    padding: 4px 8px;
    border-radius: 12px;
    font-weight: bold;
    color: white;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.status-Pending { background-color: rgba(108, 117, 125, 0.85); }
.status-Submitted { background-color: rgba(0, 123, 255, 0.85); }
.status-Approved { background-color: rgba(40, 167, 69, 0.85); }
.status-Graded { background-color: rgba(40, 167, 69, 0.85); }

@media (max-width: 768px) {
    .activity-header-card {
        flex-direction: column;
    }
    .activity-header-thumb {
        width: 100%;
        margin-right: 0;
        margin-bottom: 20px;
    }
    .activity-stats {
        flex-wrap: wrap;
    }
    .activity-meta {
        flex-direction: column;
        gap: 10px;
    }
}
</style>

<div class="row">
    <div class="col-md-12">
        
        <!-- Header Card -->
        <div class="activity-header-card">
            <div class="activity-header-thumb" style="<?php echo !empty($header_thumb) ? "background-image: url('".$header_thumb."');" : ""; ?>">
                <?php if(empty($header_thumb)) echo '<i class="fa fa-image"></i>'; ?>
            </div>
            
            <div class="activity-header-info">
                <div class="activity-header-top">
                    <h3 class="activity-header-title"><?php echo htmlspecialchars($activity['title']); ?></h3>
                    <a href="<?php echo base_url(); ?>n_asynchronous_activities" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
                </div>
                
                <div class="activity-stats">
                    <span class="stat-completed"><i class="fa fa-check-circle"></i> <?php echo $count_completed; ?> Completed</span>
                    <span class="stat-waiting"><i class="fa fa-check-circle-o"></i> <?php echo $count_waiting; ?> Waiting for Review</span>
                    <span class="stat-not-started"><i class="fa fa-minus"></i> <?php echo $count_not_started; ?> Not Started</span>
                </div>
                
                <div class="activity-meta">
                    <span><i class="fa fa-calendar"></i> Deadline: <?php echo date('F d, Y h:i A', strtotime($activity['deadline'])); ?></span>
                    <span><i class="fa fa-users"></i> Assigned to All Students and Groups</span>
                </div>
            </div>
        </div>

        <!-- Student Grid -->
        <div class="student-grid">
            <?php 
            if(!empty($student_assignments)){
                foreach($student_assignments as $s){
                    $status_class = 'status-'.$s['status'];
                    $preview_style = "";
                    $is_empty = empty($s['student_link']);
                    
                    if(!$is_empty) {
                        // If it's a google drive image, we could potentially extract ID and use google drive thumbnail API, 
                        // but since we aren't certain it's an image, we can just show a placeholder icon for "File Attached"
                        // Or we can check if it's an image extension
                        $preview_style = "background-image: url('https://image.thum.io/get/maxAge/12/width/700/" . $s['student_link'] . "'); background-color: #343a40;";
                    }
                    ?>
                    
                    <a href="<?php echo $is_empty ? 'javascript:void(0)' : $s['student_link']; ?>" <?php echo $is_empty ? '' : 'target="_blank"'; ?> class="student-card">
                        <div class="student-card-preview <?php echo $is_empty ? 'empty' : ''; ?>" style="<?php echo $preview_style; ?>">
                            <?php if($is_empty): ?>
                                <!-- Empty state -->
                            <?php else: ?>
                                <i class="fa fa-file-text" style="color: rgba(255,255,255,0.8); font-size: 40px;"></i>
                            <?php endif; ?>
                            
                            <span class="student-status-badge <?php echo $status_class; ?>">
                                <?php echo $s['status']; ?>
                            </span>
                        </div>
                        <div class="student-card-name">
                            <?php echo htmlspecialchars($s['nama']); ?>
                        </div>
                    </a>
                    
                    <?php
                }
            } else {
                echo "<p>Belum ada data siswa</p>";
            }
            ?>
        </div>
        
    </div>
</div>

<!-- Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content" style="border-radius: 12px; border: none; overflow: hidden;">
            <div class="modal-header" style="background: #fff; border-bottom: 1px solid #eee; text-align: center; position: relative; padding: 15px;">
                <button type="button" class="close" data-dismiss="modal" style="position: absolute; left: 15px; top: 15px; background: #f1f3f5; border-radius: 50%; width: 30px; height: 30px; opacity: 1;">
                    <span aria-hidden="true" style="color: #000; font-weight: normal;">&times;</span>
                </button>
                <h5 class="modal-title" id="reviewStudentName" style="font-weight: 700; margin: 0; color: #4b3d39;">Student Name's Post</h5>
            </div>
            
            <div class="modal-body" style="background: #fdfdfd; padding: 0;">
                <div style="padding: 15px 25px; border-bottom: 1px solid #eee; background: #fff;">
                    <p style="color: #6a5acd; font-weight: 600; margin-bottom: 5px; font-size: 14px;">In response to: <?php echo htmlspecialchars($activity['title']); ?></p>
                    <p id="reviewStudentNote" style="font-size: 16px; color: #333; margin: 0; font-family: 'Comic Sans MS', cursive, sans-serif;"></p>
                </div>
                
                <div id="reviewSubmissionContent" style="padding: 20px; text-align: center; background: #f4f6f8; min-height: 200px; display: flex; align-items: center; justify-content: center;">
                    <!-- Submission preview will go here -->
                </div>
                
                <div id="commentsDisplayArea" style="padding: 15px 25px; border-top: 1px solid #eee; background: #fff; display: none;">
                    <h5 style="margin-top: 0; margin-bottom: 10px; font-size: 14px; color: #555;"><i class="fa fa-comments-o"></i> Comments</h5>
                    <div id="commentsList" style="max-height: 200px; overflow-y: auto;">
                        <!-- Comments go here -->
                    </div>
                </div>
                
                <!-- Like & Comment Bar -->
                <div id="interactionBar" style="padding: 15px 25px; border-top: 1px solid #eee; border-bottom: 1px solid #eee; background: #fdfdfd; display: none;">
                    <div style="display: flex; gap: 15px; align-items: center;">
                        <button id="btnLike" class="btn btn-default btn-sm" style="border-radius: 20px; font-weight: 600; color: #555;">
                            <i class="fa fa-heart-o" id="likeIcon"></i> Like <span id="likeCount" class="badge">0</span>
                        </button>
                        <button id="btnToggleComment" class="btn btn-default btn-sm" style="border-radius: 20px; font-weight: 600; color: #555;">
                            <i class="fa fa-comment-o"></i> Comment
                        </button>
                        <div style="margin-left: auto; color: #888; font-size: 12px;" id="reviewSubmittedAt">
                            <!-- Date goes here -->
                        </div>
                    </div>
                    
                    <div id="commentSection" style="margin-top: 15px; display: none;">
                        <div style="display: flex; gap: 10px;">
                            <input type="text" id="commentInput" class="form-control" placeholder="Write a comment..." style="border-radius: 20px;">
                            <button id="btnSubmitComment" class="btn btn-primary" style="border-radius: 20px;">Post</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer" style="background: #fff; border-top: 1px solid #eee; display: flex; justify-content: space-between; padding: 15px 25px;">
                <button id="btnPrevPost" class="btn btn-default" style="font-weight: 600; border: none; color: #333;"><i class="fa fa-chevron-left"></i> Previous Post</button>
                
                <div style="display: flex; gap: 10px;">
                    <button id="btnApprove" class="btn btn-success" style="border-radius: 20px; font-weight: 600; padding: 6px 20px;"><i class="fa fa-check"></i> Approve</button>
                    <button id="btnDelete" class="btn btn-danger" style="border-radius: 20px; font-weight: 600; padding: 6px 20px;"><i class="fa fa-trash"></i> Delete</button>
                </div>
                
                <button id="btnNextPost" class="btn btn-default" style="font-weight: 600; border: none; color: #333;">Next Post <i class="fa fa-chevron-right"></i></button>
            </div>
        </div>
    </div>
</div>

<script>
    var studentAssignments = <?php echo json_encode($student_assignments); ?>;
    var currentIndex = -1;
    var currentAssignmentId = null;

    function getAvatarColorJS(name) {
        if (!name) return '#333';
        var colors = ['#f5a623', '#bd10e0', '#4a90e2', '#50e3c2', '#b8e986', '#e74c3c', '#9b59b6', '#34495e', '#16a085', '#27ae60', '#2980b9', '#f39c12', '#d35400'];
        var hash = 0;
        for (var i = 0; i < name.length; i++) {
            hash = name.charCodeAt(i) + ((hash << 5) - hash);
        }
        var index = Math.abs(hash % colors.length);
        return colors[index];
    }

    function getInitialsJS(name) {
        if (!name) return '';
        var words = name.split(' ');
        var initials = '';
        for (var i = 0; i < words.length; i++) {
            if (words[i].length > 0) {
                initials += words[i][0].toUpperCase();
            }
            if (initials.length >= 2) break;
        }
        return initials;
    }


    // Open Modal
    $('.student-card').on('click', function(e) {
        // Only open modal if it's not empty, or we could open it for all.
        // Let's open for all to allow deleting/approving empty ones if needed, 
        // but only if they have submitted something.
        var href = $(this).attr('href');
        if (href === 'javascript:void(0)') {
            return; // Empty state
        }
        
        e.preventDefault();
        
        var index = $(this).data('index');
        openReviewModal(index);
    });
    
    // Add data-index to grid items
    $('.student-grid > a').each(function(i) {
        $(this).attr('data-index', i);
    });

    function openReviewModal(index) {
        if(index < 0 || index >= studentAssignments.length) return;
        
        currentIndex = index;
        var assignment = studentAssignments[index];
        currentAssignmentId = assignment.id;
        
        // Disable prev/next if at bounds
        $('#btnPrevPost').prop('disabled', index === 0);
        $('#btnNextPost').prop('disabled', index === studentAssignments.length - 1);
        
        // Reset modal state
        $('#reviewStudentName').text(assignment.nama + "'s Post");
        $('#reviewStudentNote').text(assignment.student_note || "No note provided.");
        $('#commentSection').hide();
        $('#commentInput').val('');
        
        // Status buttons logic
        if(assignment.status === 'Approved') {
            $('#btnApprove').hide();
            $('#interactionBar').show();
        } else {
            $('#btnApprove').show();
            $('#interactionBar').hide(); // Only allow likes/comments if approved
        }
        
        // Load submission content
        var contentHtml = '';
        if(assignment.student_link) {
            contentHtml = '<a href="'+assignment.student_link+'" target="_blank" style="display:inline-block;">';
            contentHtml += '<img src="https://image.thum.io/get/maxAge/12/width/700/'+assignment.student_link+'" style="max-width: 100%; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); transition: transform 0.2s;" onmouseover="this.style.transform=\'scale(1.02)\'" onmouseout="this.style.transform=\'scale(1)\'">';
            contentHtml += '</a>';
        } else {
            contentHtml = '<p class="text-muted">No file attached.</p>';
        }
        $('#reviewSubmissionContent').html(contentHtml);
        
        // Fetch fresh details (likes, comments)
        $.ajax({
            url: '<?php echo base_url(); ?>n_asynchronous_activities/get_assignment_details',
            type: 'POST',
            data: { id_assignment: currentAssignmentId },
            dataType: 'json',
            success: function(res) {
                if(res.status === 'ok') {
                    // Update likes
                    $('#likeCount').text(res.assignment.total_likes);
                    if(res.assignment.is_liked) {
                        $('#likeIcon').removeClass('fa-heart-o').addClass('fa-heart').css('color', '#e74c3c');
                        $('#btnLike').css('color', '#e74c3c');
                    } else {
                        $('#likeIcon').removeClass('fa-heart').addClass('fa-heart-o').css('color', '');
                        $('#btnLike').css('color', '#555');
                    }
                    
                    // Render comments
                    var commentsHtml = '';
                    if(res.comments.length > 0) {
                        res.comments.forEach(function(c) {
                            var bgColor = getAvatarColorJS(c.user_name);
                            var initials = getInitialsJS(c.user_name);
                            commentsHtml += '<div style="margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px dashed #eee;">';
                            commentsHtml += '    <div style="display: flex; align-items: center; margin-bottom: 5px;">';
                            commentsHtml += '        <div class="avatar" style="width: 24px; height: 24px; font-size: 10px; margin-right: 10px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; background-color: ' + bgColor + ';">';
                            commentsHtml += '            ' + initials;
                            commentsHtml += '        </div>';
                            commentsHtml += '        <strong style="font-size: 13px;">' + c.user_name + '</strong>';
                            commentsHtml += '        <span style="font-size: 11px; color: #999; margin-left: 10px;">' + c.created_at + '</span>';
                            commentsHtml += '    </div>';
                            commentsHtml += '    <div style="font-size: 13px; padding-left: 34px;">';
                            commentsHtml += '        ' + c.comment_text.replace(/\n/g, "<br>");
                            commentsHtml += '    </div>';
                            commentsHtml += '</div>';
                        });
                        $('#commentsDisplayArea').show();
                    } else {
                        $('#commentsDisplayArea').hide();
                    }
                    $('#commentsList').html(commentsHtml);
                }
            }
        });
        
        $('#reviewModal').modal('show');
    }

    // Navigation
    $('#btnPrevPost').click(function() { openReviewModal(currentIndex - 1); });
    $('#btnNextPost').click(function() { openReviewModal(currentIndex + 1); });
    
    // Toggle Comments
    $('#btnToggleComment').click(function() {
        $('#commentSection').slideToggle();
    });
    
    // Actions
    $('#btnApprove').click(function() {
        if(!currentAssignmentId) return;
        $(this).html('<i class="fa fa-spinner fa-spin"></i> Approving...');
        $.ajax({
            url: '<?php echo base_url(); ?>n_asynchronous_activities/approve_assignment',
            type: 'POST',
            data: { id_assignment: currentAssignmentId },
            dataType: 'json',
            success: function(res) {
                if(res.status === 'ok') {
                    studentAssignments[currentIndex].status = 'Approved';
                    noti('success', 'Assignment Approved!');
                    $('#reviewModal').modal('hide');
                    setTimeout(function() { window.location.href = window.location.href.split('?')[0]; }, 1000);
                }
            }
        });
    });
    
    $('#btnDelete').click(function() {
        if(!currentAssignmentId) return;
        if(confirm("Are you sure you want to delete this submission?")) {
            $(this).html('<i class="fa fa-spinner fa-spin"></i> Deleting...');
            $.ajax({
                url: '<?php echo base_url(); ?>n_asynchronous_activities/delete_assignment',
                type: 'POST',
                data: { id_assignment: currentAssignmentId },
                dataType: 'json',
                success: function(res) {
                    if(res.status === 'ok') {
                        noti('success', 'Submission deleted.');
                        $('#reviewModal').modal('hide');
                        setTimeout(function() { window.location.href = window.location.href.split('?')[0]; }, 1000);
                    }
                }
            });
        }
    });
    
    $('#btnLike').click(function() {
        if(!currentAssignmentId) return;
        $.ajax({
            url: '<?php echo base_url(); ?>n_asynchronous_activities/toggle_like',
            type: 'POST',
            data: { id_assignment: currentAssignmentId },
            dataType: 'json',
            success: function(res) {
                if(res.status === 'ok') {
                    $('#likeCount').text(res.total_likes);
                    if(res.action === 'liked') {
                        $('#likeIcon').removeClass('fa-heart-o').addClass('fa-heart').css('color', '#e74c3c');
                        $('#btnLike').css('color', '#e74c3c');
                    } else {
                        $('#likeIcon').removeClass('fa-heart').addClass('fa-heart-o').css('color', '');
                        $('#btnLike').css('color', '#555');
                    }
                }
            }
        });
    });
    
    $('#btnSubmitComment').click(function() {
        var comment = $('#commentInput').val().trim();
        if(!comment || !currentAssignmentId) return;
        
        $(this).prop('disabled', true).text('...');
        $.ajax({
            url: '<?php echo base_url(); ?>n_asynchronous_activities/add_comment',
            type: 'POST',
            data: { id_assignment: currentAssignmentId, comment: comment },
            dataType: 'json',
            success: function(res) {
                if(res.status === 'ok') {
                    $('#commentInput').val('');
                    // Refresh modal to show new comment
                    openReviewModal(currentIndex);
                }
                $('#btnSubmitComment').prop('disabled', false).text('Post');
            }
        });
    });
</script>
