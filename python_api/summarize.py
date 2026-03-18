from flask import Flask, request, jsonify
import json

app = Flask(__name__)

@app.route('/summarize', methods=['POST'])
def summarize():
    try:
        data = request.get_json()
        total = data.get('total', 0)
        categories = data.get('categories', {})
        participants = data.get('participants', 0)
        
        # Placeholder for AI model call (to be replaced with xAI Grok or Hugging Face)
        summary = f"Your trip cost ${total:.2f}, split among {participants} people (${total/participants:.2f} each). Categories: {', '.join([f'{k}: ${v}' for k, v in categories.items()])}."
        
        return jsonify({'summary': summary})
    except Exception as e:
        return jsonify({'error': str(e)}), 500

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5000, debug=True)