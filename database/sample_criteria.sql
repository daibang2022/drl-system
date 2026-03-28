-- Script để thêm tiêu chí mẫu không thể tự đánh giá

-- Cập nhật các tiêu chí hiện có thành "không tự đánh giá"
-- (Thay đổi code theo tiêu chí bạn muốn)
UPDATE criteria 
SET can_self_evaluate = 0 
WHERE code IN ('C1', 'C2')  -- Ví dụ: C1 = Tham gia sinh hoạt, C2 = Chấp hành nội quy
LIMIT 2;

-- HOẶC tạo tiêu chí mới
INSERT INTO criteria (code, name, category, requires_proof, can_self_evaluate, is_automatic, sort_order, status, created_at, updated_at)
VALUES 
    ('CT_ATTITUDE', 'Thái độ học tập và rèn luyện', 'I', 0, 0, 0, 100, 'active', NOW(), NOW()),
    ('CT_TEAMWORK', 'Ý thức tập thể', 'III', 0, 0, 0, 101, 'active', NOW(), NOW()),
    ('CT_DISCIPLINE', 'Kỷ luật tham gia họp', 'I', 0, 0, 0, 102, 'active', NOW(), NOW());

-- Kiểm tra tiêu chí không tự đánh giá
SELECT id, code, name, category, can_self_evaluate 
FROM criteria 
WHERE can_self_evaluate = 0
ORDER BY category, sort_order;
