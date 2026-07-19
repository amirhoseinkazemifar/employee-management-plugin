<?php
$employee_avatar = EMP_Employee_Panel::get_user_avatar( $user_id, 64 );
$masked_card     = $card_number ? EMP_Employee_Panel::mask_card( $card_number ) : '';
?>
<div class="emp-panel-view" dir="rtl" lang="fa">
    <style>
        .emp-panel-view *{margin:0;padding:0;box-sizing:border-box}
        .emp-panel-view{font-family:tahoma;background:#0d1217;color:#fff;padding:20px;border-radius:24px}
        .emp-panel-view .container{max-width:760px;margin:auto}
        .emp-panel-view .topbar{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:18px}
        .emp-panel-view .profile{display:flex;align-items:center;gap:12px}
        .emp-panel-view .profile img{width:54px;height:54px;border-radius:50%;border:2px solid #2da67c;object-fit:cover}
        .emp-panel-view .profile h1{font-size:20px}.emp-panel-view .profile p{color:#97A3B3;font-size:13px}
        .emp-panel-view .notify{position:relative;background:#182026;border:1px solid rgba(255,255,255,.06);color:#fff;width:52px;height:52px;border-radius:16px;display:flex;align-items:center;justify-content:center;cursor:pointer}
        .emp-panel-view .notify-count{position:absolute;top:6px;left:6px;min-width:20px;height:20px;padding:0 5px;border-radius:999px;background:#2da67c;color:#08120D;font-size:11px;font-weight:bold;display:flex;align-items:center;justify-content:center}
        .emp-panel-view .actions{display:grid;gap:14px}
        .emp-panel-view .actions button,.emp-panel-view .actions a{height:62px;border:0;border-radius:16px;font-size:18px;font-weight:bold;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;text-decoration:none}
        .emp-panel-view .actions .p{background:#2da67c}.emp-panel-view .actions .p[disabled]{background:#4b5a55;opacity:.55;cursor:not-allowed}.emp-panel-view .actions .s{background:#39434a}
        .emp-panel-view h2{margin:28px 0 18px;font-size:28px}
        .emp-panel-view .tabs{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;background:#182026;padding:10px;border-radius:18px}
        .emp-panel-view .tabs button{height:52px;border:0;border-radius:12px;background:transparent;color:#b7c1c8;cursor:pointer}
        .emp-panel-view .tabs .active{background:#2b353d;color:#fff}
        .emp-panel-view .card{margin-top:22px;background:#11181d;border:1px solid #2c8b70;border-radius:22px;padding:20px}
        .emp-panel-view .badge{display:inline-block;background:#17352d;color:#52d59f;padding:8px 14px;border-radius:30px;font-size:14px}
        .emp-panel-view .badge.review{background:#263444;color:#77c8ff}.emp-panel-view .badge.done{background:#2b353d;color:#fff}
        .emp-panel-view .title{font-size:28px;margin-top:16px}
        .emp-panel-view .owner{display:flex;align-items:center;gap:8px;color:#aeb8bf;margin-top:10px}
        .emp-panel-view .owner svg{width:18px;height:18px;stroke:#8ad8b0}
        .emp-panel-view .info{display:flex;justify-content:space-between;color:#aeb8bf;margin:18px 0 8px}
        .emp-panel-view .bar{height:8px;background:#202b31;border-radius:99px;overflow:hidden}
        .emp-panel-view .fill{height:100%;background:#2da67c}
        .emp-panel-view .tasks{margin-top:20px;background:#0b1014;border-radius:16px;padding:14px}
        .emp-panel-view .task{display:flex;align-items:center;gap:10px;padding:10px 0;cursor:pointer}
        .emp-panel-view .task input{display:none}
        .emp-panel-view .task input:disabled+.box{opacity:.35}
        .emp-panel-view .box{width:24px;height:24px;border:2px solid #50606b;border-radius:6px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
        .emp-panel-view .task input:checked+.box{background:#2da67c;border-color:#2da67c}
        .emp-panel-view .task input:checked+.box:after{content:"✓";color:#fff;font-weight:bold}
        .emp-panel-view .task.done span:last-child{color:#fff}
        .emp-panel-view hr{border:none;height:1px;background:#26323a;margin:18px 0}
        .emp-panel-view .btns{display:grid;grid-template-columns:1fr 1fr;gap:12px}
        .emp-panel-view .btns button,.emp-panel-view .btns a{height:56px;border:0;border-radius:14px;font-size:16px;font-weight:bold;text-decoration:none;display:flex;align-items:center;justify-content:center}
        .emp-panel-view .chat{background:#39434a;color:#fff}.emp-panel-view .submit{background:#4b5a55;color:#d8d8d8;opacity:.5;cursor:not-allowed}.emp-panel-view .submit.enabled{background:#2da67c;opacity:1;cursor:pointer;color:#fff}
        .emp-panel-view .bankbox{margin-top:14px;background:#182026;border-radius:16px;padding:16px}.emp-panel-view .bankrow{display:flex;gap:10px;flex-wrap:wrap}.emp-panel-view .bankrow input{flex:1;min-width:220px;height:52px;border-radius:12px;border:1px solid #2c8b70;background:#0d1217;color:#fff;padding:0 14px}.emp-panel-view .bankrow button{height:52px;padding:0 24px;border:0;border-radius:12px;background:#2da67c;color:#fff;cursor:pointer}.emp-panel-view .card-display{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}.emp-panel-view .card-mask{font-size:18px;font-weight:bold;letter-spacing:1px}.emp-panel-view .empty{padding:34px 24px;text-align:center;color:#97A3B3}
        @media(max-width:600px){.emp-panel-view .tabs,.emp-panel-view .btns{grid-template-columns:1fr}.emp-panel-view .title{font-size:22px}.emp-panel-view .topbar{align-items:flex-start}.emp-panel-view .notify{width:48px;height:48px}}
    </style>
    <div class="container emp-project-panel" data-chat-url="<?php echo esc_url( $chat_page_url ); ?>">
        <div class="topbar">
            <div class="profile">
                <img src="<?php echo esc_url( $employee_avatar ); ?>" alt="">
                <div>
                    <h1><?php echo esc_html( $employee_name ); ?></h1>
                    <?php if ( $employee_bio ) : ?>
                        <p><?php echo esc_html( $employee_bio ); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <button class="notify emp-notification-bell" type="button" aria-label="اعلان‌ها">
                🔔
                <span class="notify-count"<?php echo empty( $notifications ) ? ' style="display:none"' : ''; ?>><?php echo esc_html( count( $notifications ) ); ?></span>
            </button>
        </div>

        <div class="actions">
            <button class="p emp-request-project" type="button" <?php disabled( empty( $request_state['allowed'] ) ); ?>>درخواست پروژه جديد</button>
            <a class="s" href="<?php echo esc_url( $chat_page_url ); ?>">پيام به مديريت</a>
        </div>

        <div class="bankbox emp-bank-card-box">
            <div style="font-weight:bold;margin-bottom:10px">شماره کارت</div>
            <?php if ( $masked_card ) : ?>
                <div class="card-display emp-bank-card-display">
                    <div class="card-mask"><?php echo esc_html( $masked_card ); ?></div>
                    <button type="button" class="emp-card-edit-toggle">ويرايش</button>
                </div>
            <?php endif; ?>
            <form class="bankrow emp-bank-card-form"<?php echo $masked_card ? ' style="display:none"' : ''; ?>>
                <input type="text" name="card_number" inputmode="numeric" maxlength="19" placeholder="شماره کارت" value="<?php echo $masked_card ? esc_attr( $card_number ) : ''; ?>">
                <button type="submit">ذخيره</button>
            </form>
        </div>

        <h2>مديريت پروژه‌ها</h2>
        <div class="tabs emp-project-tabs">
            <button class="active" type="button" data-filter="all">همه پروژه‌ها</button>
            <button type="button" data-filter="active">در حال انجام</button>
            <button type="button" data-filter="done">تکميل شده</button>
            <button type="button" data-filter="review">نياز به بازبينی</button>
        </div>

        <?php if ( empty( $projects ) ) : ?>
            <div class="card empty">هنوز پروژه‌ای به شما تخصیص داده نشده است.</div>
        <?php endif; ?>

        <?php foreach ( $projects as $project ) : ?>
            <?php
            $badge_class = 'badge';
            if ( 'review' === $project['status_filter'] ) {
                $badge_class .= ' review';
            } elseif ( 'done' === $project['status_filter'] ) {
                $badge_class .= ' done';
            }
            $chat_link = add_query_arg( array( 'project_id' => (int) $project['id'] ), $chat_page_url );
            ?>
            <div class="card emp-project-card" data-status="<?php echo esc_attr( $project['status_filter'] ); ?>" data-project-id="<?php echo esc_attr( $project['id'] ); ?>">
                <span class="<?php echo esc_attr( $badge_class ); ?>"><?php echo esc_html( $project['status_label'] ); ?></span>
                <div class="title"><?php echo esc_html( $project['title'] ); ?></div>
                <div class="owner">
                    <svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="4"></circle><path d="M4 20c0-4 3.5-6 8-6s8 2 8 6"></path></svg>
                    <span><?php echo esc_html( $employee_name ); ?></span>
                </div>
                <div class="info"><span>پيشرفت پروژه</span><span class="emp-progress-text"><?php echo esc_html( $project['progress_percent'] ); ?>%</span></div>
                <div class="bar"><div class="fill emp-progress-fill" style="width:<?php echo esc_attr( $project['progress_percent'] ); ?>%"></div></div>

                <div class="tasks">
                    <?php foreach ( $project['tasks'] as $index => $task ) : ?>
                        <?php
                        $is_clickable = $task['is_done'] || 0 === $index || ! empty( $project['tasks'][ $index - 1 ]['is_done'] );
                        ?>
                        <label class="task <?php echo ! empty( $task['is_done'] ) ? 'done' : ''; ?>">
                            <input
                                type="checkbox"
                                <?php checked( ! empty( $task['is_done'] ) ); ?>
                                <?php disabled( ! $is_clickable ); ?>
                                data-task-id="<?php echo esc_attr( $task['id'] ); ?>"
                                data-task-order="<?php echo esc_attr( $task['order'] ); ?>"
                            >
                            <span class="box"></span>
                            <span><?php echo esc_html( $task['title'] ); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <hr>
                <div class="btns">
                    <a class="chat" href="<?php echo esc_url( $chat_link ); ?>">چت با مشتري</a>
                    <button class="submit emp-deliver-project <?php echo $project['all_tasks_done'] ? 'enabled' : ''; ?>" type="button" <?php disabled( ! $project['all_tasks_done'] ); ?>>تحويل پروژه</button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
