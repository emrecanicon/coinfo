from fastapi import Request

from services.sentiment_service import SentimentService


def get_sentiment_service(request: Request) -> SentimentService:
    return request.app.state.sentiment
