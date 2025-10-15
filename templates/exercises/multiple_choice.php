<?php
function renderMultipleChoice($exercise, $user_answers = []) {
    $data = json_decode($exercise['data'], true);
    $last_answer = end($user_answers);
    $user_choice = $last_answer ? json_decode($last_answer['answer_data'], true)['choice'] : null;
    ?>
    <div class="exercise multiple-choice" data-exercise-id="<?php echo $exercise['id']; ?>">
        <h5><?php echo htmlspecialchars($exercise['question']); ?></h5>
        
        <?php if(isset($data['description'])): ?>
            <div class="exercise-description mb-3">
                <?php echo $data['description']; ?>
            </div>
        <?php endif; ?>

        <div class="options">
            <?php foreach($data['options'] as $key => $option): ?>
                <div class="form-check">
                    <input class="form-check-input" type="radio" 
                           name="answer_<?php echo $exercise['id']; ?>" 
                           id="option_<?php echo $exercise['id']; ?>_<?php echo $key; ?>"
                           value="<?php echo $key; ?>"
                           <?php echo ($user_choice == $key) ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="option_<?php echo $exercise['id']; ?>_<?php echo $key; ?>">
                        <?php echo htmlspecialchars($option); ?>
                    </label>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if($last_answer): ?>
            <div class="feedback mt-3">
                <div class="alert <?php echo $last_answer['is_correct'] ? 'alert-success' : 'alert-danger'; ?>">
                    <?php if($last_answer['is_correct']): ?>
                        <i class="fas fa-check-circle"></i> Risposta corretta!
                    <?php else: ?>
                        <i class="fas fa-times-circle"></i> Risposta errata. La risposta corretta è: 
                        <strong><?php echo $data['options'][$data['correct_answer']]; ?></strong>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

function checkMultipleChoiceAnswer($exercise, $user_answer) {
    $data = json_decode($exercise['data'], true);
    return $user_answer['choice'] == $data['correct_answer'];
}
?>