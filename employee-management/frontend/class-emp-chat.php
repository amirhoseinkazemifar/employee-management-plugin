<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'EMP_Chat' ) ) {
    class EMP_Chat {
        protected $wpdb;
        protected $panel_logic;

        public function __construct( $db = null ) {
            global $wpdb;
            $this->wpdb        = $db ?: $wpdb;
            $this->panel_logic = new EMP_Employee_Panel( $this->wpdb );
        }

        public function get_project_chat_context( $user_id ) {
            $project_id = isset( $_GET['project_id'] ) ? absint( wp_unslash( $_GET['project_id'] ) ) : 0;
            $project    = null;

            if ( EMP_Employee_Panel::is_employee( $user_id ) ) {
                if ( $project_id && $this->panel_logic->employee_owns_project( $user_id, $project_id ) ) {
                    $project = $this->panel_logic->get_project( $project_id );
                }
                if ( ! $project ) {
                    $projects = $this->panel_logic->get_employee_projects( $user_id, 'all' );
                    $project  = ! empty( $projects ) ? $projects[0] : null;
                }
            } else {
                $project = $this->panel_logic->get_current_customer_project( $user_id, $project_id );
            }

            if ( ! $project ) {
                return array(
                    'project'           => null,
                    'project_id'        => 0,
                    'other_user'        => null,
                    'messages'          => array(),
                    'messages_html'     => '',
                    'last_id'           => 0,
                    'is_online'         => false,
                    'sending_disabled'  => false,
                    'disabled_message'  => '',
                );
            }

            $other_user_id = EMP_Employee_Panel::is_employee( $user_id ) ? (int) $project['customer_id'] : (int) $project['employee_id'];
            $other_user    = $other_user_id ? get_userdata( $other_user_id ) : null;
            $messages_data = $this->get_messages( $project['id'], $user_id, 0 );

            $sending_disabled = false;
            $disabled_message = '';
            if ( ! empty( $project['support_ends_at'] ) && strtotime( $project['support_ends_at'] ) < current_time( 'timestamp' ) ) {
                $sending_disabled = true;
                $disabled_message = 'مدت زمان پشتیبانی رایگان این پروژه به پایان رسیده است.';
            }

            return array(
                'project'          => $project,
                'project_id'       => (int) $project['id'],
                'other_user'       => $other_user,
                'messages'         => $messages_data['messages'],
                'messages_html'    => $messages_data['html'],
                'last_id'          => $messages_data['last_id'],
                'is_online'        => $other_user_id ? $this->is_online( $other_user_id, (int) $project['id'] ) : false,
                'sending_disabled' => $sending_disabled,
                'disabled_message' => $disabled_message,
            );
        }

        public function get_messages( $project_id, $user_id, $last_id = 0 ) {
            $table       = $this->panel_logic->table( 'messages' );
            $project_col = $this->panel_logic->pick_column( $table, array( 'project_id', 'emp_project_id' ) );
            if ( ! $project_col || ! $this->panel_logic->has_table( $table ) ) {
                return array(
                    'messages' => array(),
                    'html'     => '',
                    'last_id'  => 0,
                );
            }

            $this->update_online_status( $user_id, (int) $project_id );

            $sql = $this->wpdb->prepare( "SELECT * FROM {$table} WHERE {$project_col} = %d", (int) $project_id );
            if ( $last_id > 0 ) {
                $sql .= $this->wpdb->prepare( ' AND id > %d', (int) $last_id );
            }
            $sql .= ' ORDER BY id ASC';

            $rows = (array) $this->wpdb->get_results( $sql, ARRAY_A );
            $messages = array();
            $html     = '';
            $last     = $last_id;

            foreach ( $rows as $row ) {
                $message    = $this->normalize_message( $row );
                $message['attachments'] = $this->get_message_attachments( $message['id'] );
                $messages[] = $message;
                $html      .= $this->format_message_html( $message, $user_id );
                $last       = max( $last, (int) $message['id'] );
            }

            return array(
                'messages' => $messages,
                'html'     => $html,
                'last_id'  => $last,
            );
        }

        protected function normalize_message( array $row ) {
            $sender_id = 0;
            foreach ( array( 'sender_id', 'sender_user_id', 'user_id' ) as $key ) {
                if ( isset( $row[ $key ] ) ) {
                    $sender_id = (int) $row[ $key ];
                    break;
                }
            }

            $receiver_id = 0;
            foreach ( array( 'receiver_id', 'receiver_user_id', 'target_user_id' ) as $key ) {
                if ( isset( $row[ $key ] ) ) {
                    $receiver_id = (int) $row[ $key ];
                    break;
                }
            }

            $body = '';
            foreach ( array( 'message', 'message_text', 'content', 'body' ) as $key ) {
                if ( isset( $row[ $key ] ) ) {
                    $body = (string) $row[ $key ];
                    break;
                }
            }

            return array(
                'id'          => isset( $row['id'] ) ? (int) $row['id'] : 0,
                'project_id'  => isset( $row['project_id'] ) ? (int) $row['project_id'] : 0,
                'sender_id'   => $sender_id,
                'receiver_id' => $receiver_id,
                'message'     => $body,
                'created_at'  => ! empty( $row['created_at'] ) ? (string) $row['created_at'] : current_time( 'mysql' ),
                'attachments' => array(),
                'is_read'     => ! empty( $row['is_read'] ),
            );
        }

        protected function get_message_attachments( $message_id ) {
            $table       = $this->panel_logic->table( 'attachments' );
            $message_col = $this->panel_logic->pick_column( $table, array( 'message_id', 'chat_message_id' ) );
            if ( ! $message_col || ! $this->panel_logic->has_table( $table ) ) {
                return array();
            }

            $rows = (array) $this->wpdb->get_results(
                $this->wpdb->prepare( "SELECT * FROM {$table} WHERE {$message_col} = %d ORDER BY id ASC", (int) $message_id ),
                ARRAY_A
            );

            $attachments = array();
            foreach ( $rows as $row ) {
                $attachments[] = array(
                    'id'   => isset( $row['id'] ) ? (int) $row['id'] : 0,
                    'name' => ! empty( $row['file_name'] ) ? (string) $row['file_name'] : ( ! empty( $row['name'] ) ? (string) $row['name'] : 'فایل پیوست' ),
                    'url'  => ! empty( $row['file_url'] ) ? esc_url( $row['file_url'] ) : ( ! empty( $row['url'] ) ? esc_url( $row['url'] ) : '' ),
                );
            }

            return $attachments;
        }

        public function format_message_html( $message, $current_user_id = 0 ) {
            $is_sender   = (int) $current_user_id === (int) $message['sender_id'];
            $user_id     = $is_sender ? (int) $message['sender_id'] : (int) $message['sender_id'];
            $avatar      = EMP_Employee_Panel::get_user_avatar( $user_id, 76 );
            $direction   = $is_sender ? 'send' : 'receive';
            $message_html = nl2br( esc_html( $message['message'] ) );
            $time        = wp_date( 'H:i', strtotime( $message['created_at'] ) );

            ob_start();
            ?>
            <div class="message <?php echo esc_attr( $direction ); ?>" data-message-id="<?php echo esc_attr( $message['id'] ); ?>">
                <img src="<?php echo esc_url( $avatar ); ?>" alt="">
                <div>
                    <div class="bubble">
                        <?php if ( $message_html ) : ?>
                            <?php echo wp_kses_post( $message_html ); ?>
                        <?php endif; ?>
                        <?php if ( ! empty( $message['attachments'] ) ) : ?>
                            <?php foreach ( $message['attachments'] as $attachment ) : ?>
                                <a class="file-box" href="<?php echo esc_url( $attachment['url'] ); ?>" target="_blank" rel="noopener noreferrer">
                                    <span>📄</span>
                                    <span><?php echo esc_html( $attachment['name'] ); ?></span>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <div class="time">امروز - <?php echo esc_html( $time ); ?></div>
                    </div>
                </div>
            </div>
            <?php
            return (string) ob_get_clean();
        }

        public function is_online( $user_id, $project_id = 0 ) {
            return (bool) get_transient( $this->get_online_key( $user_id, $project_id ) );
        }

        public function update_online_status( $user_id, $project_id = 0 ) {
            set_transient( $this->get_online_key( $user_id, $project_id ), time(), 6 * MINUTE_IN_SECONDS );
        }

        protected function get_online_key( $user_id, $project_id = 0 ) {
            return 'emp_chat_online_' . absint( $user_id ) . '_' . absint( $project_id );
        }
    }
}
