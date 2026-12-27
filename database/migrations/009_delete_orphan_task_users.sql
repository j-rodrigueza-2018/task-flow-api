-- Remove task assignments of users who are no longer members of the task's board.
DELETE FROM task_users TU USING tasks T
WHERE TU.task_id = T.id
    AND NOT EXISTS (
        SELECT 1
        FROM board_users BU
        WHERE BU.board_id = T.board_id
            AND BU.user_id = TU.user_id
    );