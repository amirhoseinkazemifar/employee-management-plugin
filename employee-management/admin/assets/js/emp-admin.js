jQuery(function($){
  $('.emp-task-sortable').sortable({axis:'y'});
  $(document).on('change','.emp-assign-project',function(){
    var select = $(this);
    $.post(empAdmin.ajaxUrl,{action:'emp_assign_project',nonce:empAdmin.nonce,project_id:select.data('project-id'),employee_id:select.val()},function(response){
      if(!response.success){
        alert(response.data && response.data.message ? response.data.message : empAdmin.i18n.confirmDelete);
      }
    });
  });
  $(document).on('click','.emp-confirm-action',function(e){
    if(!window.confirm(empAdmin.i18n.confirmDelete)){
      e.preventDefault();
    }
  });
});
