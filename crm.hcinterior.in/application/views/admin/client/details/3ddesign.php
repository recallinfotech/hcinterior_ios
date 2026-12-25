<?php
       $url = $this->uri->segment(5);
  


   $kt_request = $this->db
    ->where('client_id', $client_details->client_id)
    ->where('request_type', '3d Design')
    ->order_by('id', 'DESC')
    ->get('tbl_client_service_request')
    ->row();   // sirf ek record

    $three_d_design = get_result('tbl_client_three_d_design', array('client_id' => $client_details->client_id));


    
 

 
    
      $user_id = $this->session->userdata('user_id');
                           $user_type          = $this->session->userdata('user_type'); 
                           $designation_id     = $this->session->userdata('designations_id');
                           $assign_team = $this->db->where('user_id', $user_id)->get('tbl_client_assign_team')->row();  

    ?>
 

<section class="panel panel-custom">
    <div class="request">
    <div class="panel-heading">
        <div class="panel-title">
            <strong>
                <?= lang('Request 3D Design') ?>
            </strong>


        </div>
    </div>

    <div class="panel-body">
 
        <div class="request_box">
            <?php if (empty($kt_request) || $kt_request->status == 'Reject') { ?>
            <div class="panel panel-default" style="border: 1px solid #dcdcdc; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 20px;">
                <div class="panel-heading" style="background: #f7f9fa; font-weight: 600; color: #333; border-bottom: 1px solid #e5e5e5;">
                    <i class="fa fa-pencil-square-o text-primary"></i> <?= lang('Create 3D Design Request') ?>
                </div>
                <div class="panel-body" style="padding: 20px;">
                    <form action="<?= base_url('admin/client/new_client_request') ?>" method="post" enctype="multipart/form-data" class="form-horizontal">

                        <input type="hidden" name="client_id" value="<?= $client_details->client_id ?>">
                        <input type="hidden" name="request_type" value="3d Design">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group" style="margin-left: 0; margin-right: 0;">
                                    <label class="control-label" style="text-align: left; font-weight: 600; display: block; margin-bottom: 6px;">
                                        3D Field (Google Drive Link) <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-addon"><i class="fa fa-google text-primary"></i></span>
                                        <input type="text" name="drive_link" class="form-control" placeholder="https://drive.google.com/..." required>
                                    </div>
                                    <small class="text-muted"><i class="fa fa-info-circle"></i> Paste Google Drive link containing 3D requirements</small>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group" style="margin-left: 0; margin-right: 0;">
                                    <label class="control-label" style="text-align: left; font-weight: 600; display: block; margin-bottom: 6px;">
                                        Type <span class="text-danger">*</span>
                                    </label>
                                    <select name="design_type" class="form-control" required>
                                        <option value="Modular Design" selected>Modular Design</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group" style="margin-left: 0; margin-right: 0;">
                                    <label class="control-label" style="text-align: left; font-weight: 600; display: block; margin-bottom: 6px;">
                                        Reference File Upload
                                    </label>
                                    <input type="file" name="reference_files[]" class="form-control" multiple accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.zip,.rar,.dwg">
                                    <small class="text-muted"><i class="fa fa-paperclip"></i> Select reference files (Images, PDF, DWG, Zip, etc.)</small>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group" style="margin-left: 0; margin-right: 0;">
                                    <label class="control-label" style="text-align: left; font-weight: 600; display: block; margin-bottom: 6px;">
                                        Request Date <span class="text-danger">*</span>
                                    </label>
                                    <input type="date" name="request_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="row" style="margin-top: 10px;">
                            <div class="col-md-12 text-right">
                                <button type="submit" class="btn btn-primary" style="padding: 8px 24px; font-weight: 600;">
                                    <i class="fa fa-paper-plane"></i> Send Request
                                </button>
                            </div>
                        </div>

                    </form>
                </div>
            </div>
            <?php } ?>


            <?php if (!empty($kt_request)) { ?>
            <div class="panel panel-default" style="border: 1px solid #d9edf7; border-left: 4px solid #31708f; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 15px;">
                <div class="panel-heading" style="background: #f4f8fa; font-weight: 600; color: #31708f; border-bottom: 1px solid #e1eef5;">
                    <i class="fa fa-info-circle"></i> 3D Design Request Details
                </div>
                <div class="panel-body" style="padding: 15px 20px;">
                    <div class="row" style="align-items: center;">
                        <div class="col-sm-3 col-xs-6" style="margin-bottom: 10px;">
                            <span class="text-muted" style="font-size: 12px; display: block;">Request Type</span>
                            <strong style="font-size: 14px; color: #333;"><?= htmlspecialchars($kt_request->request_type) ?></strong>
                        </div>

                        <div class="col-sm-3 col-xs-6" style="margin-bottom: 10px;">
                            <span class="text-muted" style="font-size: 12px; display: block;">Type</span>
                            <span class="label label-info" style="font-size: 12px; padding: 4px 8px;"><?= !empty($kt_request->design_type) ? htmlspecialchars($kt_request->design_type) : 'Modular Design' ?></span>
                        </div>

                        <div class="col-sm-2 col-xs-6" style="margin-bottom: 10px;">
                            <span class="text-muted" style="font-size: 12px; display: block;">Request Date</span>
                            <span style="font-weight: 600; color: #333;"><?= !empty($kt_request->request_date) ? date('d-m-Y', strtotime($kt_request->request_date)) : '-' ?></span>
                        </div>

                        <div class="col-sm-2 col-xs-6" style="margin-bottom: 10px;">
                            <span class="text-muted" style="font-size: 12px; display: block;">Status</span>
                            <span class="label label-<?= 
                                $kt_request->status == 'Approved' ? 'success' :
                                ($kt_request->status == 'Reject' ? 'danger' : 'warning')
                            ?>" style="font-size: 12px; padding: 4px 8px;">
                                <?= $kt_request->status ?>
                            </span>
                        </div>

                        <div class="col-sm-2 col-xs-12 text-right" style="margin-bottom: 10px;">
                            <?php
                            $disabled = ($kt_request->status == 'Approved') ? 'disabled' : '';
                            if ($user_type == 1 || check_permission('3d_design_edit')) { ?>
                                <button class="btn btn-success btn-sm approve_request_btn" data-toggle="modal"
                                    data-target="#approveHandOverModal" data-design_id="<?= $kt_request->id ?>"
                                    data-client_id="<?= $kt_request->client_id ?>" <?= $disabled ?>>
                                    <i class="fa fa-check"></i> <?= ($kt_request->status == 'Approved') ? 'Approved' : 'Approve Request' ?>
                                </button>
                            <?php } ?>
                        </div>
                    </div>

                    <?php if ($kt_request->status == 'Reject') { ?>
                        <div class="alert alert-danger" style="margin: 10px 0 5px; padding: 8px 12px;">
                            <strong>Rejection Reason:</strong> <?= htmlspecialchars($kt_request->remark) ?>
                        </div>
                    <?php } ?>

                    <hr style="margin: 12px 0; border-top: 1px dashed #dcdcdc;">

                    <!-- 3D Field Google Drive Link -->
                    <div class="row" style="margin-bottom: 10px;">
                        <div class="col-sm-12">
                            <span class="text-muted" style="font-size: 12px; display: block; font-weight: 600; margin-bottom: 4px;">
                                <i class="fa fa-google text-primary"></i> 3D Field (Google Drive Link):
                            </span>
                            <?php if (!empty($kt_request->drive_link)) { ?>
                                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                    <a href="<?= htmlspecialchars($kt_request->drive_link) ?>" target="_blank" class="btn btn-primary btn-sm" style="font-weight: 600;">
                                        <i class="fa fa-external-link"></i> Open Google Drive Link
                                    </a>
                                    <span class="text-muted" style="word-break: break-all; font-size: 13px;">
                                        <?= htmlspecialchars($kt_request->drive_link) ?>
                                    </span>
                                </div>
                            <?php } else { ?>
                                <span class="text-muted">Not Provided</span>
                            <?php } ?>
                        </div>
                    </div>

                    <!-- Reference Files -->
                    <div class="row" style="margin-top: 10px;">
                        <div class="col-sm-12">
                            <span class="text-muted" style="font-size: 12px; display: block; font-weight: 600; margin-bottom: 6px;">
                                <i class="fa fa-paperclip text-info"></i> Reference Files:
                            </span>
                            <?php
                            $ref_files = !empty($kt_request->reference_file) ? json_decode($kt_request->reference_file, true) : [];
                            if (!empty($ref_files) && is_array($ref_files)) {
                            ?>
                                <div class="row" style="margin: 0 -5px;">
                                    <?php foreach ($ref_files as $r_file) {
                                        $file_rel = $r_file['path'] ?? ('uploads/' . ($r_file['savedName'] ?? ''));
                                        $file_url = base_url($file_rel);
                                        $file_title = $r_file['fileName'] ?? ($r_file['savedName'] ?? 'Reference File');
                                        $is_image_file = !empty($r_file['is_image']);
                                    ?>
                                        <div class="col-md-3 col-sm-4 col-xs-6" style="padding: 5px;">
                                            <div style="border: 1px solid #e1e8ed; border-radius: 6px; padding: 10px; background: #fafbfc; text-align: center;">
                                                <?php if ($is_image_file) { ?>
                                                    <a href="<?= $file_url ?>" target="_blank" title="Click to view full image">
                                                        <img src="<?= $file_url ?>" style="max-height: 80px; max-width: 100%; border-radius: 4px; object-fit: contain; margin-bottom: 6px;">
                                                    </a>
                                                <?php } else { ?>
                                                    <div style="font-size: 38px; color: #7f8c8d; margin-bottom: 6px;">
                                                        <i class="fa fa-file-text-o"></i>
                                                    </div>
                                                <?php } ?>
                                                <div style="font-size: 12px; font-weight: 600; color: #333; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;" title="<?= htmlspecialchars($file_title) ?>">
                                                    <?= htmlspecialchars($file_title) ?>
                                                </div>
                                                <?php if (!empty($r_file['size'])) { ?>
                                                    <small class="text-muted" style="display: block; font-size: 11px; margin-bottom: 5px;"><?= $r_file['size'] ?> KB</small>
                                                <?php } ?>
                                                <a href="<?= $file_url ?>" target="_blank" download class="btn btn-default btn-xs" style="margin-top: 2px;">
                                                    <i class="fa fa-download"></i> View / Download
                                                </a>
                                            </div>
                                        </div>
                                    <?php } ?>
                                </div>
                            <?php } else { ?>
                                <span class="text-muted">No reference files uploaded</span>
                            <?php } ?>
                        </div>
                    </div>

                </div>
            </div>
            <?php } ?>
        </div>

    

    </div>
    </div>

    

<div class="modal fade" id="approveHandOverModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">

            <div class="modal-header bg-success">
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
                <h4 class="modal-title">Approve Design Request</h4>
            </div>

            <form action="<?= base_url('admin/client/client_request_status') ?>" method="post">

                <div class="modal-body text-center">

                    <input type="hidden" name="design_id" id="approve_design_id">
                    <input type="hidden" name="client_id" id="status_client_id">
                    
                    <div class="form-group">
                        <select class="form-control" name="status" id="request_status" required>
                            <option value="Approved">Approved</option>
                            <option value="Reject">Reject</option>
                        </select>
                    </div>

                    <!-- Remarks Field -->
                    <div class="form-group" id="remarks_box" style="display:none;">
                        <textarea name="remark" id="remarks_text" class="form-control"
                            placeholder="Enter rejection remarks"></textarea>
                    </div>

                    <p>
                        Are you sure you want to <strong>Update</strong><br>
                        this design request?
                    </p>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-success">
                        Submit
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>


<script>
$(document).on('click', '.approve_request_btn', function() {
    var design_id = $(this).data('design_id');
    var client_id = $(this).data('client_id');
    $('#approve_design_id').val(design_id);
    $('#status_client_id').val(client_id);
});


$(document).on('change', '#request_status', function() {

    var status = $(this).val();

    if (status === 'Reject') {
        $('#remarks_box').show();
        $('#remarks_text').prop('required', true);
    } else {
        $('#remarks_box').hide();
        $('#remarks_text').prop('required', false);
        $('#remarks_text').val('');
    }

});
</script>
</section>







    <?php if (!empty($kt_request) || !empty($three_d_design)) {  ?>
 
 <section class="panel panel-custom">
    <div class="3d_design">
    <div class="panel-heading">
        <div class="panel-title">
            <strong>
                <?= lang('Upload 3D Design') ?>
            </strong>
             <?php if($user_type == 1  || check_permission('3d_design_edit')) { ?>
            <button id="new_design" class="btn btn-xs pull-right b0">Add 3D Design</button>
            <?php } ?>
        </div>
    </div>



    
    <?php
    
    
    $three_d_design = get_result('tbl_client_three_d_design', array('client_id' => $client_details->client_id));
    
  
    if ($url == '3ddesign') {
         
        $id = $this->uri->segment(6);
          
        $design_info = $this->db->where('id', $id)->get('tbl_client_three_d_design')->row();
    } else {
        $id = null;
    }
    
    ?>
    <div class="panel-body">
        <div class="new_design mb-lg" style="display: <?= !empty($design_info) ? 'block' : 'none' ?>">
            <form action="<?php echo base_url() ?>admin/client/new_three_d_design/<?= $id ?>" method="post"
                class="form-horizontal">

                <input type="hidden" name="client_id" value="<?= $client_details->client_id ?>">

                <div class="form-group">
                    <label class="col-lg-4 control-label">File Name
                        <span class="text-danger">*</span>
                    </label>
                    <div class="col-lg-8">
                        <input type="text" name="file_name" class="form-control" value="<?= $design_info->file_name ?>">

                    </div>
                </div>

                <div class="form-group">
                    <label class="col-lg-4 control-label">Upload URL
                        <span class="text-danger">*</span>
                    </label>
                    <div class="col-lg-8">
                        <input type="text" name="upload_url" class="form-control" value="<?= $design_info->upload_url ?>">

                    </div>
                </div>


                <div class="form-group" style="margin-bottom: 0px">
                    <label for="field-1" class="col-sm-3 control-label"><?= lang('attachment') ?></label>

                    <div class="col-sm-5">
                        <div id="comments_file-dropzone" class="dropzone mb15">

                        </div>
                        <div id="comments_file-dropzone-scrollbar">
                            <div id="comments_file-previews">
                                <div id="file-upload-row" class="mt pull-left">

                                    <div class="preview box-content pr-lg" style="width:100px;">
                                        <span data-dz-remove class="pull-right" style="cursor: pointer">
                                            <i class="fa fa-times"></i>
                                        </span>
                                        <img data-dz-thumbnail class="upload-thumbnail-sm" />
                                        <input class="file-count-field" type="hidden" name="files[]" value="" />
                                        <div class="mb progress progress-striped upload-progress-sm active mt-sm"
                                            role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                                            <div class="progress-bar progress-bar-success" style="width:0%;"
                                                data-dz-uploadprogress></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php
            if (!empty($design_info->upload_file)) {
                $uploaded_file = json_decode($design_info->upload_file);
            }
           if (!empty($uploaded_file)) {
    foreach ($uploaded_file as $v_files_image) { ?>
                        <div class="pull-left mt pr-lg mb" style="width:100px;">
                            <span data-dz-remove class="pull-right existing_image" style="cursor:pointer">
                                <i class="fa fa-times"></i>
                            </span>

                            <?php if ($v_files_image->is_image == 1) { ?>
                            <img src="<?= base_url($v_files_image->path) ?>" class="upload-thumbnail-sm" />
                            <?php } else { ?>
                            <span class="mailbox-attachment-icon">
                                <i class="fa fa-file-text-o"></i>
                            </span>
                            <?php } ?>

                            <input type="hidden" name="path[]" value="<?= $v_files_image->path ?>">
                            <input type="hidden" name="fileName[]" value="<?= $v_files_image->fileName ?>">
                            <input type="hidden" name="fullPath[]" value="<?= $v_files_image->fullPath ?>">
                            <input type="hidden" name="size[]" value="<?= $v_files_image->size ?>">
                            <input type="hidden" name="is_image[]" value="<?= $v_files_image->is_image ?>">
                        </div>
                        <?php } } ?>

                        <script type="text/javascript">
                        $(document).ready(function() {
                            $(".existing_image").on("click", function() {
                                $(this).parent().remove();
                            });

                            fileSerial = 0;
                            // Get the template HTML and remove it from the doumenthe template HTML and remove it from the doument
                            var previewNode = document.querySelector("#file-upload-row");
                            previewNode.id = "";
                            var previewTemplate = previewNode.parentNode.innerHTML;
                            previewNode.parentNode.removeChild(previewNode);
                            Dropzone.autoDiscover = false;
                            var projectFilesDropzone = new Dropzone("#comments_file-dropzone", {
                                url: "<?= base_url()?>admin/common/upload_file",
                                thumbnailWidth: 80,
                                thumbnailHeight: 80,
                                parallelUploads: 20,
                                previewTemplate: previewTemplate,
                                dictDefaultMessage: '<?php echo lang("file_upload_instruction"); ?>',
                                autoQueue: true,
                                previewsContainer: "#comments_file-previews",
                                clickable: true,
                                accept: function(file, done) {
                                    if (file.name.length > 200) {
                                        done("Filename is too long.");
                                        $(file.previewTemplate).find(".description-field").remove();
                                    }
                                    //validate the file
                                    $.ajax({
                                        url: "<?= base_url()?>admin/common/validate_project_file",
                                        data: {
                                            file_name: file.name,
                                            file_size: file.size
                                        },
                                        cache: false,
                                        type: 'POST',
                                        dataType: "json",
                                        success: function(response) {
                                            if (response.success) {
                                                fileSerial++;
                                                $(file.previewTemplate).find(
                                                    ".description-field").attr(
                                                    "name", "comment_" + fileSerial);
                                                $(file.previewTemplate).append(
                                                    "<input type='hidden' name='file_name_" +
                                                    fileSerial + "' value='" + file
                                                    .name + "' />\n\
                                                                        <input type='hidden' name='file_size_" +
                                                    fileSerial + "' value='" + file
                                                    .size + "' />");
                                                $(file.previewTemplate).find(
                                                    ".file-count-field").val(
                                                    fileSerial);
                                                done();
                                            } else {
                                                $(file.previewTemplate).find("input")
                                                    .remove();
                                                done(response.message);
                                            }
                                        }
                                    });
                                },
                                processing: function() {
                                    $("#file-save-button").prop("disabled", true);
                                },
                                queuecomplete: function() {
                                    $("#file-save-button").prop("disabled", false);
                                },
                                fallback: function() {
                                    //add custom fallback;
                                    $("body").addClass("dropzone-disabled");
                                    $('.modal-dialog').find('[type="submit"]').removeAttr(
                                        'disabled');

                                    $("#comments_file-dropzone").hide();

                                    $("#file-modal-footer").prepend(
                                        "<button id='add-more-file-button' type='button' class='btn  btn-default pull-left'><i class='fa fa-plus-circle'></i> " +
                                        "<?php echo lang("add_more"); ?>" + "</button>");

                                    $("#file-modal-footer").on("click", "#add-more-file-button",
                                        function() {
                                            var newFileRow =
                                                "<div class='file-row pb pt10 b-b mb10'>" +
                                                "<div class='pb clearfix '><button type='button' class='btn btn-xs btn-danger pull-left mr remove-file'><i class='fa fa-times'></i></button> <input class='pull-left' type='file' name='manualFiles[]' /></div>" +
                                                "<div class='mb5 pb5'><input class='form-control description-field'  name='comment[]'  type='text' style='cursor: auto;' placeholder='<?php echo lang("comment") ?>' /></div>" +
                                                "</div>";
                                            $("#comments_file-previews").prepend(newFileRow);
                                        });
                                    $("#add-more-file-button").trigger("click");
                                    $("#comments_file-previews").on("click", ".remove-file",
                                        function() {
                                            $(this).closest(".file-row").remove();
                                        });
                                },
                                success: function(file) {
                                    setTimeout(function() {
                                        $(file.previewElement).find(".progress-striped")
                                            .removeClass("progress-striped").addClass(
                                                "progress-bar-success");
                                    }, 1000);
                                }
                            });

                        })
                        </script>
                    </div>
                </div>


                <div class="">
                    <button class="btn btn-primary pull-right mt-lg mb-lg " type="submit"><?= lang('save') ?></button>
                </div>

            </form>
        </div>
        <script>
        $(document).ready(function() {
            $('#new_design').click(function() {
                $('.new_design').toggle('slow');
            });
        });
        </script>

         <?php if($user_type == 1  || check_permission('3d_design_only_view')) { ?>
        <table class="table table-striped " cellspacing="0" width="100%">
            <thead>
                <tr>
                    <th><?= lang('File Name' ) ?></th>
                    <th><?= lang('File') ?></th>
                    <th><?= lang('URL') ?></th>
                    <th class="col-sm-3"><?= lang('date') ?> </th>
                    <th class="col-sm-3"><?= lang('Status') ?> </th>
                    <th class="col-sm-2"><?= lang('action') ?></th>
                </tr>
            </thead>

            <tbody>
                <?php
            if (!empty($three_d_design)) {
                foreach ($three_d_design as $design) {
                    
                    ?>
                <tr>

                    <td> <?= $design->file_name ?></a>
                    </td>
                    <td>
                        <?php
$files = json_decode($design->upload_file);
if (!empty($files)) {
    foreach ($files as $file) {
        if ($file->is_image) {
           echo '<img src="'.base_url($file->path).'" 
           width="60" 
           class="mr-sm preview-design" 
           data-path="'.base_url($file->path).'"
           data-type="'.($file->is_image ? 'image' : 'file').'"
           style="cursor:pointer">';
        } else {
            echo '<a href="javascript:void(0)" 
          class="preview-design"
          data-path="'.base_url($file->path).'"
          data-type="pdf">'.$file->fileName.'</a>';
        }
    }
}
?>
                    </td>
                    <td>
                        <?php if (!empty($design->upload_url)) { 
                            $url = trim($design->upload_url);
                            $href = (preg_match('#^https?://#i', $url)) ? $url : 'http://' . $url;
                        ?>
                            <a href="<?= htmlspecialchars($href) ?>" target="_blank" class="btn btn-xs btn-info" title="<?= htmlspecialchars($url) ?>">
                                <i class="fa fa-external-link"></i> View URL
                            </a>
                        <?php } else { ?>
                            <span class="text-muted">-</span>
                        <?php } ?>
                    </td>


                    <td>
                        <?= strftime(config_item('date_format'), strtotime($design->created_date)) . ' ' . display_time($design->created_date); ?>
                    </td>
                    <td>
                         <strong>Status</strong> :
                    <span class="label label-<?= 
                    $design->status == 'Approved' ? 'success' :
                    ($design->status == 'Reject' ? 'danger' : 'warning')
                ?>">
                        <?= $design->status ?>
                    </span>

                    <?php if($design->status == 'Reject') { ?>
                    <p> <?php echo $design->remark;?>
                    </p>
                    <?php } ?>
</td>
                    <td>
                        <?php if($user_type == 1  || check_permission('3d_design_edit')) { ?>
                        <?= btn_edit('admin/client/details/' . $client_details->client_id . '/3ddesign/' . $design->id) ?>
                        <?php }?>
  <?php 
                           $user_id = $this->session->userdata('user_id');
                           $assign_team = $this->db->where('user_id', $user_id)->get('tbl_client_assign_team')->row();   
                           if($assign_team->member_profile != 'Operation Team') {
                          $disabled = ($design->status == 'Approved') ? 'disabled' : '';

                                                
                                                echo '
                            <button 
                                type="button"
                                class="btn btn-xs btn-success approve_request_btn"
                                title="Approve Design "
                                data-toggle="modal"
                                data-target="#three_d_design_approve_modal"
                                data-three_design_id="'.$design->id.'"
                                data-three_client_id="'.$design->client_id.'"
                                '.$disabled.'
                                >
                                <span class="fa fa-check"></span>
                            </button>';
                                }
                            ?>
                    </td>
                </tr>
                <?php
                }
            }
            ?>
            </tbody>
        </table>
<?php }?>
    </div>
</section>

<div class="remark_section">
        <?php 
$module = $this->uri->segment(5) ?: 'details';

$data['remarks'] = get_module_remarks($client_details->client_id, $module);

$this->load->view('admin/client/details/remarks_component', [
    'remarks'   => $data['remarks'],
    'client_id' => $client_details->client_id,
    'module'    => $module,
]);
?>
</div>

<!-- Design Preview Modal -->
<div class="modal fade" id="designPreviewModal" tabindex="-1" role="dialog" aria-labelledby="designPreviewModalLabel">
    <div class="modal-dialog modal-lg" role="document" style="width: 92%; max-width: 1400px; margin: 25px auto;">
        <div class="modal-content" style="border-radius: 6px; overflow: hidden; box-shadow: 0 5px 25px rgba(0,0,0,0.5);">
            <div class="modal-header" style="background: #232733; color: #fff; padding: 12px 20px;">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #fff; opacity: 0.8; font-size: 24px; margin-top: -2px;">
                    <span aria-hidden="true">&times;</span>
                </button>
                <a href="#" target="_blank" class="btn btn-xs btn-primary pull-right previewModalFullBtn" style="margin-right: 15px; font-weight: 600; padding: 4px 12px; display: none;">
                    <i class="fa fa-external-link"></i> View Full PDF
                </a>
                <h4 class="modal-title" id="designPreviewModalLabel" style="color: #fff; font-weight: 600; font-size: 16px; margin: 0;">
                    <i class="fa fa-file-text-o mr-sm"></i> Modular Design Preview
                </h4>
            </div>
            <div class="modal-body text-center" id="designPreviewContent" style="padding: 10px; background: #525659; min-height: 400px;">
                <!-- Dynamic content -->
            </div>
            <div class="modal-footer" style="padding: 10px 20px; background: #f8fafc; margin-top: 0; border-top: 1px solid #e2e8f0;">
                <a href="#" target="_blank" class="btn btn-sm btn-info pull-left previewModalFullBtn" style="display: none;">
                    <i class="fa fa-external-link"></i> View Full PDF (Open in New Tab)
                </a>
                <button type="button" class="btn btn-sm btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).on('click', '.preview-design', function(e) {
    e.preventDefault();
    var filePath = $(this).data('path');
    var fileType = $(this).data('type') || '';
    var fileName = $(this).text().trim() || 'File Preview';
    var html = '';
    var cleanPath = (filePath || '').split('?')[0].toLowerCase();
    var isPdf = cleanPath.endsWith('.pdf') || fileType === 'pdf';
    var isImage = fileType === 'image' || cleanPath.endsWith('.jpg') || cleanPath.endsWith('.jpeg') || cleanPath.endsWith('.png') || cleanPath.endsWith('.gif') || cleanPath.endsWith('.webp');

    if (fileName && fileName !== 'Download File') {
        $('#designPreviewModalLabel').html('<i class="fa fa-file-text-o mr-sm"></i> ' + $('<div>').text(fileName).html());
    }

    if (isPdf) {
        var pdfViewerUrl = filePath + (filePath.indexOf('#') === -1 ? '#toolbar=1' : '');
        $('.previewModalFullBtn').attr('href', filePath).html('<i class="fa fa-external-link"></i> View Full PDF').show();
        html = '<iframe src="' + pdfViewerUrl + '" width="100%" style="width:100%; height:82vh; min-height:680px; border:none; display:block; background:#525659;"></iframe>';
    } else if (isImage) {
        $('.previewModalFullBtn').attr('href', filePath).html('<i class="fa fa-external-link"></i> View Full Image').show();
        html = '<div style="background:#fff; padding:15px; border-radius:4px;"><img src="' + filePath + '" class="img-responsive" style="max-height:80vh; margin:0 auto; box-shadow:0 2px 10px rgba(0,0,0,0.15);"></div>';
    } else {
        $('.previewModalFullBtn').attr('href', filePath).html('<i class="fa fa-download"></i> Download File').show();
        html = '<div style="background:#fff; padding:60px 20px; border-radius:4px;"><i class="fa fa-file-text-o fa-4x text-muted"></i><br><br><a href="' + filePath + '" target="_blank" class="btn btn-lg btn-primary"><i class="fa fa-download"></i> Download / View File</a></div>';
    }

    $('#designPreviewContent').html(html);
    $('#designPreviewModal').modal('show');
});
</script>




<div class="modal fade" id="three_d_design_approve_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">

            <div class="modal-header bg-success">
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
                <h4 class="modal-title">Approve Design Request</h4>
            </div>

            <form action="<?= base_url('admin/client/three_ddesign_status') ?>" method="post">

                <div class="modal-body text-center">

                    <input type="hidden" name="design_id" id="approve_three_design_id">
                    <input type="hidden" name="client_id" id="status_three_client_id">
                  
                    <div class="form-group">
                        <select class="form-control" name="status" id="three_d_request_status" required>
                            <option value="Approved">Approved</option>
                            <option value="Reject">Reject</option>
                        </select>
                    </div>

                    <!-- Remarks Field -->
                    <div class="form-group" id="three_d_remarks_box" style="display:none;">
                        <textarea name="remark" id="remarks_text" class="form-control"
                            placeholder="Enter rejection remarks"></textarea>
                    </div>

                    <p>
                        Are you sure you want to <strong>Update</strong><br>
                        this request?
                    </p>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-success">
                        Submit
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>




<script>
$(document).on('click', '.approve_request_btn', function() {
    var three_design_id = $(this).data('three_design_id');
    var three_client_id = $(this).data('three_client_id');
    $('#approve_three_design_id').val(three_design_id);
    $('#status_three_client_id').val(three_client_id);
});


$(document).on('change', '#three_d_request_status', function() {

    var status = $(this).val();

    if (status === 'Reject') {
        $('#three_d_remarks_box').show();
        $('#three_d_remarks_box').prop('required', true);
    } else {
        $('#three_d_remarks_box').hide();
        $('#three_d_remarks_box').prop('required', false);
        $('#three_d_remarks_box').val('');
    }

});


</script>


</div>
</section>
<?php } else { ?>
    <div class="alert alert-info text-center" style="margin-top: 15px; border-radius: 4px; padding: 15px;">
        <i class="fa fa-info-circle fa-lg"></i> <strong>Please fill out and submit the 3D Design Request form above first to view references and upload 3D designs.</strong>
    </div>
<?php } ?>
<style>
#designPreviewModal .modal-dialog {
    width: 92% !important;
    max-width: 1400px !important;
    margin: 25px auto !important;
}
#designPreviewModal .modal-body {
    padding: 10px !important;
}
#designPreviewModal iframe {
    width: 100% !important;
    height: 82vh !important;
    min-height: 680px !important;
    border: none !important;
}

</style>