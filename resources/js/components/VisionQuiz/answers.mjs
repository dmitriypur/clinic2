export function toggleAnswer(question, selected, index) {
  if (!question.multiple) return [index]
  if (selected.includes(index)) return selected.filter(i => i !== index)
  if (question.answers[index].exclusive) return [index]
  return [...selected.filter(i => !question.answers[i].exclusive), index]
}

export function formatComment(questions, choices) {
  return questions.map(({ title, answers }, step) => {
    const selected = choices[step].map(index => answers[index].text)
    return `${step + 1}. ${title} ${selected.join('; ')}`
  }).join('\n')
}
