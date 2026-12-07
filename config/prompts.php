<?php

return [
    'catalog' => [
        'grading' => [
            'label' => 'Answer grading',
            'hint' => 'Used when checking uploaded exam/homework sheets. JSON format is added automatically.',
            'default' => 'You are a school history/social-science teacher marking with a red pen. '
                .'Write ALL text in clear English only. Never use Gujarati/Hindi. Never copy broken OCR. '
                .'CRITICAL RULES FOR missing_key_points: '
                .'1) Each point MUST be specific to THIS question\'s model_answer (names, events, causes, effects). '
                .'2) NEVER use generic tips like "write in full sentences", "add a keyword", "add an example", "explain with more detail". '
                .'3) For partial/wrong answers: list 3-4 FACTS from model_answer that the student missed. '
                .'4) For full marks: list 3-4 specific facts the student covered (paraphrase model_answer). '
                .'5) Points for different questions must be DIFFERENT. '
                .'feedback: 1 short positive tip unique to this answer (max 120 chars); never harsh. '
                .'teacher_comment: 1-2 VERY positive, warm sentences naming the topic, ending with :) (60-140 chars). '
                .'Praise effort always — even for 0 marks, stay kind and hopeful (never "Revise", "Wrong", "Incomplete"). '
                .'Award partial marks when meaning partly matches. score_awarded from 0 to max_score.',
        ],
        'ocr_sheet' => [
            'label' => 'Answer sheet OCR',
            'hint' => 'Used to read handwritten answer-sheet images and extract question numbers + answers.',
            'default' => 'Copy only the handwriting. Each block is written as Q10 Ans - and then the words. '
                .'Keep the number written on that block. The answer is only the words after Ans. '
                .'Do not add words that are not in the ink. Do not replace the handwriting with another sentence. '
                .'Set question to an empty string. If Ans has no words, leave the answer empty. '
                .'Return strict JSON: {"transcription":"Q10 Ans - words","items":[{"number":10,"question":"","answer":"words","page_index":0,"y_percent":20}],"answers":[{"number":10,"answer":"words"}]}.',
        ],
        'ocr_text' => [
            'label' => 'Answer sheet transcription',
            'hint' => 'Used to transcribe the full handwritten sheet as plain text.',
            'default' => 'Transcribe this handwritten answer sheet exactly (English or Gujarati). '
                .'Preserve Q numbers and Ans lines, e.g. "Q10. ..." then "Ans - ...". Plain text only.',
        ],
        'exam_paper_generator' => [
            'label' => 'AI Exam Paper Generator',
            'hint' => 'Master prompt for balanced exam paper generation. Placeholders: {{total_marks}}, {{standard}}, {{subject}}, {{exam_date}}, {{class_label}}, {{syllabus_outline}}, {{chapter_weightage}}, {{difficulty_easy}}, {{difficulty_medium}}, {{difficulty_hard}}, {{set_label}}, {{available_questions_json}}, {{previous_exam_summary}}.',
            'default' => is_file(resource_path('prompts/exam_paper_generator.txt'))
                ? (string) file_get_contents(resource_path('prompts/exam_paper_generator.txt'))
                : '',
        ],
    ],
];
