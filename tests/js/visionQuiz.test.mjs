import { test } from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { toggleAnswer, formatComment } from '../../resources/js/components/VisionQuiz/answers.mjs'

const { questions } = JSON.parse(readFileSync(new URL('../../resources/data/vision-quiz.json', import.meta.url)))
test('one line per question with all selected answers', () => {
  const comment = formatComment(questions, [[0], [0, 1], [0], [2], [2]])
  const lines = comment.split('\n')
  assert.equal(lines.length, 5)
  assert.equal(lines[0], '1. Сколько лет ребёнку? до 1 года')
  assert.equal(lines[1], '2. Что вас беспокоит? Щурится, подносит всё близко к лицу; Плохо видит вдаль, доску')
  assert.ok(lines[4].endsWith('Подобрать очки или линзы'))
})

test('exclusive choice clears complaints in both directions', () => {
  const q = questions[1]
  assert.deepEqual(toggleAnswer(q,[0],1), [0,1])
  assert.deepEqual(toggleAnswer(q,[0,1],6), [6])
  assert.deepEqual(toggleAnswer(q,[6],1), [1])
  assert.deepEqual(toggleAnswer(q,[1],1), [])
  assert.deepEqual(toggleAnswer(questions[0],[1],2), [2])
})
