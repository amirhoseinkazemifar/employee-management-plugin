<?php
$project     = ! empty( $chat_context['project'] ) ? $chat_context['project'] : null;
$other_user  = ! empty( $chat_context['other_user'] ) ? $chat_context['other_user'] : null;
$project_id  = ! empty( $chat_context['project_id'] ) ? (int) $chat_context['project_id'] : 0;
$avatar_url  = $other_user ? EMP_Employee_Panel::get_user_avatar( $other_user->ID, 104 ) : EMP_Employee_Panel::get_user_avatar( $user_id, 104 );
$display     = $other_user ? EMP_Employee_Panel::get_user_name( $other_user->ID ) : 'گفتگو';
$status_text = ! empty( $chat_context['is_online'] ) ? '🟢 آنلاین' : '⚪ آفلاین';
?>
<div class="emp-chat-view" dir="rtl" lang="fa" data-project-id="<?php echo esc_attr( $project_id ); ?>" data-last-id="<?php echo esc_attr( isset( $chat_context['last_id'] ) ? (int) $chat_context['last_id'] : 0 ); ?>" data-disabled="<?php echo ! empty( $chat_context['sending_disabled'] ) ? '1' : '0'; ?>">
    <div class="chat-wrapper">
        <div class="chat-header">
            <div class="user">
                <div class="avatar"><img src="<?php echo esc_url( $avatar_url ); ?>" alt=""></div>
                <div class="user-info">
                    <h2><?php echo esc_html( $display ); ?></h2>
                    <span class="emp-chat-status"><?php echo esc_html( $status_text ); ?></span>
                </div>
            </div>
            <?php if ( $project ) : ?>
                <div class="emp-chat-project-title"><?php echo esc_html( $project['title'] ); ?></div>
            <?php endif; ?>
        </div>

        <div class="chat-body emp-chat-body">
            <?php if ( ! empty( $chat_context['messages_html'] ) ) : ?>
                <?php echo wp_kses_post( $chat_context['messages_html'] ); ?>
            <?php else : ?>
                <div class="emp-chat-empty">هنوز پیامی در این گفتگو ثبت نشده است.</div>
            <?php endif; ?>
        </div>

        <form class="chat-input emp-chat-form">
            <input type="file" class="emp-chat-file" hidden>
            <button class="attach emp-chat-attach" type="button">📎</button>
            <input class="input emp-chat-message" type="text" placeholder="پيام خود را بنويسيد..." <?php disabled( empty( $project_id ) || ! empty( $chat_context['sending_disabled'] ) ); ?>>
            <button class="send-btn emp-chat-send" type="submit" <?php disabled( empty( $project_id ) || ! empty( $chat_context['sending_disabled'] ) ); ?>>ارسال</button>
        </form>
        <div class="emp-chat-attachment-preview"></div>
        <?php if ( ! empty( $chat_context['sending_disabled'] ) ) : ?>
            <div class="emp-chat-disabled"><?php echo esc_html( $chat_context['disabled_message'] ); ?></div>
        <?php endif; ?>
    </div>
</div>
