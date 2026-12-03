<?php
declare(strict_types=1);
final class PersonnelDeactivationController
{
    public function __construct(private PersonnelDeactivation $model){}
    public function handle(array $user,bool $save=false):void
    {
        if($save&&!validCsrf()){http_response_code(403);echo 'Solicitud inválida.';return;}
        $raw=($save?$_POST:$_GET)['id']??null;
        if(!is_string($raw)||!preg_match('/^[1-9][0-9]{0,9}$/D',$raw)){http_response_code(400);echo 'Identificador inválido.';return;}
        $id=(int)$raw;$row=$this->model->preview($id);
        if(!$row){http_response_code(404);echo 'Personal no encontrado.';return;}
        if(!(int)$row['activo']){http_response_code(409);echo 'El colaborador ya está inactivo.';return;}
        $error='';$formReason='';
        if($save){try{$this->model->deactivate($id,$_POST,(int)$user['id_usuario']);$_SESSION['personnel_deactivated']=$id;redirectTo('/personal/ficha?id='.$id);}
            catch(InvalidArgumentException){http_response_code(422);$error='Ingresá un motivo válido y confirmá la baja.';$formReason=is_string($_POST['motivo']??null)?$_POST['motivo']:'';}
            catch(UnexpectedValueException){http_response_code(409);$error='La baja no es posible: cambió el resumen o afectaría tu cuenta o al último administrador. Recargá la ficha.';}
            catch(OutOfBoundsException){http_response_code(404);echo 'Personal no encontrado.';return;}}
        renderView('personnel/deactivate',['row'=>$row,'error'=>$error,'formReason'=>$formReason]);
    }
}
