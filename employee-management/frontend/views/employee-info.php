<?php
$employee_name = $employee_user ? EMP_Employee_Panel::get_user_name( $employee_user->ID ) : '';
$employee_bio  = $employee_user ? EMP_Employee_Panel::get_user_bio( $employee_user->ID ) : '';
$employee_img  = $employee_user ? EMP_Employee_Panel::get_user_avatar( $employee_user->ID, 180 ) : '';
?>
<div class="emp-employee-info-view" dir="rtl" lang="fa">
    <div class="container">
        <div class="card">
            <div class="header">
                <div class="employee">
                    <div class="avatar"><img src="<?php echo esc_url( $employee_img ); ?>" alt="کارمند"></div>
                    <div class="employee-info">
                        <h1><?php echo esc_html( $employee_name ); ?></h1>
                        <?php if ( $employee_bio ) : ?>
                            <p><?php echo esc_html( $employee_bio ); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <a class="chat-btn" href="<?php echo esc_url( $chat_page_url ); ?>">💬 چت با کارمند</a>
            </div>

            <div class="section-title">پروژه‌های مربوط به اين کارمند</div>
            <?php foreach ( $projects as $item ) : ?>
                <?php if ( (int) $item['employee_id'] !== (int) $employee_user->ID ) { continue; } ?>
                <div class="project">
                    <div class="project-header">
                        <div class="project-info">
                            <h3><?php echo esc_html( $item['title'] ); ?></h3>
                            <?php if ( ! empty( $item['description'] ) ) : ?>
                                <p><?php echo esc_html( $item['description'] ); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="status"><?php echo esc_html( $item['status_label'] ); ?></div>
                    </div>
                    <div class="progress"><div class="progress-fill" style="width:<?php echo esc_attr( $item['progress_percent'] ); ?>%"></div></div>
                    <div class="progress-footer">
                        <span><?php echo esc_html( $item['progress_percent'] ); ?>٪ پيشرفت</span>
                        <span><?php echo esc_html( $item['status_label'] ); ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
