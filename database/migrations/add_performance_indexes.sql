CREATE INDEX idx_ssa_period_user ON student_self_assessments(assessment_period_id, user_id);
CREATE INDEX idx_ssa_period_status ON student_self_assessments(assessment_period_id, status);
CREATE INDEX idx_users_branch ON users(branch_id);
CREATE INDEX idx_users_department ON users(department_id);
CREATE INDEX idx_branches_department ON branches(department_id);
