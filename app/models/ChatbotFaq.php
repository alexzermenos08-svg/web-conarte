<?php

class ChatbotFaq extends Model
{
    // Preguntas activas, para el bot.
    public function activas(): array
    {
        return $this->db->query('SELECT * FROM chatbot_faq WHERE activo = 1 ORDER BY id_faq')->fetchAll();
    }

    public function todas(): array
    {
        return $this->db->query('SELECT * FROM chatbot_faq ORDER BY activo DESC, id_faq')->fetchAll();
    }

    public function obtener(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM chatbot_faq WHERE id_faq = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(array $d): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO chatbot_faq (pregunta, respuesta, palabras_clave, activo)
             VALUES (:pregunta, :respuesta, :claves, :activo)'
        );
        $stmt->execute($this->parametros($d));
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, array $d): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE chatbot_faq SET pregunta = :pregunta, respuesta = :respuesta,
                    palabras_clave = :claves, activo = :activo WHERE id_faq = :id'
        );
        return $stmt->execute($this->parametros($d) + ['id' => $id]);
    }

    public function cambiarActivo(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE chatbot_faq SET activo = 1 - activo WHERE id_faq = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function eliminar(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM chatbot_faq WHERE id_faq = :id');
        return $stmt->execute(['id' => $id]);
    }

    private function parametros(array $d): array
    {
        return [
            'pregunta'  => $d['pregunta'],
            'respuesta' => $d['respuesta'],
            'claves'    => $d['palabras_clave'] !== '' ? $d['palabras_clave'] : null,
            'activo'    => !empty($d['activo']) ? 1 : 0,
        ];
    }
}
