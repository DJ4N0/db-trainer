<?php
function renderSqlQuery($exercise, $user_answers = []) {
    $data = json_decode($exercise['data'], true);
    $last_answer = end($user_answers);
    $user_query = $last_answer ? json_decode($last_answer['answer_data'], true)['query'] : '';
    ?>
    <div class="exercise sql-query" data-exercise-id="<?php echo $exercise['id']; ?>">
        <h5><?php echo htmlspecialchars($exercise['question']); ?></h5>
        
        <?php if(isset($data['schema'])): ?>
            <div class="schema mb-3">
                <h6>Schema del database:</h6>
                <pre class="bg-light p-3 border rounded"><code><?php echo htmlspecialchars($data['schema']); ?></code></pre>
            </div>
        <?php endif; ?>

        <?php if(isset($data['sample_data'])): ?>
            <div class="sample-data mb-3">
                <h6>Dati di esempio:</h6>
                <div class="table-responsive">
                    <?php echo $data['sample_data']; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="form-group">
            <label for="sql_query_<?php echo $exercise['id']; ?>">Scrivi la tua query SQL:</label>
            <textarea class="form-control" id="sql_query_<?php echo $exercise['id']; ?>" 
                      name="answer_<?php echo $exercise['id']; ?>[query]" 
                      rows="5" placeholder="SELECT * FROM ..."><?php echo htmlspecialchars($user_query); ?></textarea>
        </div>

        <?php if($last_answer): ?>
            <div class="feedback mt-3">
                <div class="alert <?php echo $last_answer['is_correct'] ? 'alert-success' : 'alert-danger'; ?>">
                    <?php if($last_answer['is_correct']): ?>
                        <i class="fas fa-check-circle"></i> Query corretta!
                    <?php else: ?>
                        <i class="fas fa-times-circle"></i> Query errata. <?php echo $data['hint'] ?? 'Controlla la sintassi e la logica.'; ?>
                    <?php endif; ?>
                </div>
                
                <?php if(isset($data['expected_result'])): ?>
                    <div class="expected-result mt-2">
                        <h6>Risultato atteso:</h6>
                        <pre class="bg-light p-2 border rounded"><code><?php echo htmlspecialchars($data['expected_result']); ?></code></pre>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

function checkSqlQueryAnswer($exercise, $user_answer) {
    // In un'implementazione reale, qui eseguiremmo la query e confronteremmo i risultati
    // Per ora, usiamo una soluzione semplificata
    $data = json_decode($exercise['data'], true);
    $user_query = trim(strtolower($user_answer['query']));
    $expected_query = trim(strtolower($data['expected_query']));
    
    // Rimuovi spazi multipli e confronta
    $user_query = preg_replace('/\s+/', ' ', $user_query);
    $expected_query = preg_replace('/\s+/', ' ', $expected_query);
    
    return $user_query === $expected_query;
}
?>