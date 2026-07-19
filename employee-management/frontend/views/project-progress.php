<?php
$employee_name = $employee_user ? EMP_Employee_Panel::get_user_name( $employee_user->ID ) : '';
$employee_bio  = $employee_user ? EMP_Employee_Panel::get_user_bio( $employee_user->ID ) : '';
$employee_img  = $employee_user ? EMP_Employee_Panel::get_user_avatar( $employee_user->ID, 140 ) : '';
$current_marked = false;
?>
<div class="emp-progress-view" dir="rtl" lang="fa">
    <div class="container">
        <div class="card">
            <div class="header">
                <div class="avatar"><img src="<?php echo esc_url( $employee_img ); ?>" alt=""></div>
                <div class="info">
                    <h1><?php echo esc_html( $employee_name ); ?></h1>
                    <?php if ( $employee_bio ) : ?><p><?php echo esc_html( $employee_bio ); ?></p><?php endif; ?>
                </div>
            </div>

            <div class="steps">
                <?php foreach ( $project['tasks'] as $task ) : ?>
                    <?php
                    $icon_class = 'wait';
                    $icon_text  = '○';
                    if ( ! empty( $task['is_done'] ) ) {
                        $icon_class = 'done';
                        $icon_text  = '✓';
                    } elseif ( ! $current_marked ) {
                        $icon_class = 'progress';
                        $icon_text  = '⌛';
                        $current_marked = true;
                    }
                    ?>
                    <div class="step">
                        <div class="icon <?php echo esc_attr( $icon_class ); ?>"><?php echo esc_html( $icon_text ); ?></div>
                        <div class="title"><?php echo esc_html( $task['title'] ); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
