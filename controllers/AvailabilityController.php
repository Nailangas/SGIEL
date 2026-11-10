<?php
declare(strict_types=1);

final class AvailabilityController
{
    public function __construct(private AuxiliaryAvailability $model){}
    public function handle(array $user,bool $save=false):void
    {
        if($save&&!validCsrf()){http_response_code(403);echo 'Solicitud inválida.';return;}
        $row=$this->model->forUser((int)$user['id_usuario']);
        if(!$row){http_response_code(403);echo 'Se requiere un legajo activo de Auxiliar de Sala vinculado a tu cuenta.';return;}
        $error='';
        if($save){try{$this->model->save((int)$user['id_usuario'],$_POST);redirectTo('/disponibilidad');}
            catch(InvalidArgumentException){http_response_code(422);$error='Disponibilidad inválida. Revisá los días y turnos.';}
            catch(UnexpectedValueException){http_response_code(409);$error='La disponibilidad o sus asignaciones cambiaron. Recargá la página.';}
            catch(DomainException $e){http_response_code(409);$error=$e->getMessage();}
            catch(OutOfBoundsException){http_response_code(403);echo 'El legajo ya no está habilitado.';return;}}
        renderView('availability/index',['row'=>$row,'error'=>$error]);
    }
}
