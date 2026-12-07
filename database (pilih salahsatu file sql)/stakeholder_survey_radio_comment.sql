-- Apply once to an existing stakeholder survey installation.
-- Do not apply this upgrade after creating the tables from stakeholder_survey.sql.
ALTER TABLE stakeholder_survey_questions
  ADD COLUMN comment_required ENUM('Y','N') NOT NULL DEFAULT 'N' AFTER comment_prompt_indonesian;

ALTER TABLE stakeholder_survey_answers
  ADD COLUMN comment_answer TEXT NULL AFTER answer;
